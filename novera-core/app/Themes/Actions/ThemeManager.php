<?php

declare(strict_types=1);

namespace App\Themes\Actions;

use App\Core\Actions\AuditLogger;
use App\Themes\Domain\TemplateResolver;
use App\Themes\Models\Theme;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use RuntimeException;
use Throwable;
use ZipArchive;

final class ThemeManager
{
    public const string DEFAULT_THEME = 'novera-default';

    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function activeSlug(): string
    {
        try {
            if (! Schema::hasTable('themes')) {
                return self::DEFAULT_THEME;
            }

            $active = Theme::query()->where('is_active', true)->value('slug');
            if (is_string($active) && $active !== '' && is_dir($this->themePath($active))) {
                return $active;
            }
        } catch (Throwable) {
            return self::DEFAULT_THEME;
        }

        return self::DEFAULT_THEME;
    }

    /**
     * @return list<string>
     */
    public function viewPaths(): array
    {
        $paths = [];
        $active = $this->activeSlug();
        $visited = [];
        $current = $active;

        while ($current !== '' && ! isset($visited[$current])) {
            $visited[$current] = true;
            $viewsDir = $this->themePath($current).DIRECTORY_SEPARATOR.'views';
            if (is_dir($viewsDir)) {
                $paths[] = $viewsDir;
            }

            $parent = $this->parentSlugOf($current);
            $current = is_string($parent) ? $parent : '';
        }

        $defaultViews = $this->themePath(self::DEFAULT_THEME).DIRECTORY_SEPARATOR.'views';
        if (! isset($visited[self::DEFAULT_THEME]) && is_dir($defaultViews)) {
            $paths[] = $defaultViews;
        }

        return $paths;
    }

    public function resolveView(
        string $viewName,
        ?string $pageOverride = null,
        ?string $siteTemplate = null,
        ?string $coreFallback = null,
    ): string {
        $fallback = $coreFallback ?? self::DEFAULT_THEME.'::'.$viewName;
        $activeView = View::exists('theme::'.$viewName) ? 'theme::'.$viewName : null;

        return TemplateResolver::resolve([
            'page_override' => $pageOverride !== null && View::exists($pageOverride) ? $pageOverride : null,
            'site_template' => $siteTemplate !== null && View::exists($siteTemplate) ? $siteTemplate : null,
            'theme_view' => $activeView,
            'core_fallback' => $fallback,
        ]);
    }

    private function parentSlugOf(string $slug): ?string
    {
        try {
            if (Schema::hasTable('themes')) {
                $parent = Theme::query()->where('slug', $slug)->value('parent_slug');
                if (is_string($parent) && $parent !== '') {
                    return $parent;
                }
            }
        } catch (Throwable) {
            // Fall through to theme.json
        }

        $manifestPath = $this->themePath($slug).DIRECTORY_SEPARATOR.'theme.json';
        if (is_file($manifestPath)) {
            $decoded = json_decode((string) file_get_contents($manifestPath), true);
            if (is_array($decoded) && is_string($decoded['parent'] ?? null) && $decoded['parent'] !== '') {
                return $decoded['parent'];
            }
        }

        return null;
    }

    public function themePath(string $slug): string
    {
        return base_path('extensions/themes/'.$slug);
    }

    public function install(string $slug): Theme
    {
        $dir = $this->themePath($slug);
        $manifestPath = $dir.DIRECTORY_SEPARATOR.'theme.json';

        if (! is_file($manifestPath)) {
            throw new RuntimeException("فایل theme.json برای تم [{$slug}] یافت نشد.");
        }

        $raw = json_decode((string) file_get_contents($manifestPath), true);
        if (! is_array($raw)) {
            throw new RuntimeException("ساختار theme.json برای تم [{$slug}] نامعتبر است.");
        }

        $id = is_string($raw['id'] ?? null) && $raw['id'] !== '' ? $raw['id'] : $slug;
        if (preg_match('/^[a-z0-9\-]+$/', $id) !== 1) {
            throw new RuntimeException("شناسه تم [{$id}] معتبر نیست.");
        }

        $theme = Theme::query()->updateOrCreate(
            ['slug' => $id],
            [
                'name' => is_string($raw['name'] ?? null) ? $raw['name'] : $id,
                'version' => is_string($raw['version'] ?? null) ? $raw['version'] : '0.1.0',
                'parent_slug' => is_string($raw['parent'] ?? null) ? $raw['parent'] : null,
                'manifest_json' => $raw,
            ],
        );

        $this->audit->record('theme.installed', 'theme', $id);

        return $theme;
    }

    public function activate(string $slug): Theme
    {
        $theme = Theme::query()->where('slug', $slug)->first();
        if ($theme === null) {
            $theme = $this->install($slug);
        }

        if (! is_dir($this->themePath($theme->slug).DIRECTORY_SEPARATOR.'views')) {
            throw new RuntimeException("پوشه views برای تم [{$theme->slug}] وجود ندارد.");
        }

        $activated = DB::transaction(function () use ($theme): Theme {
            Theme::query()->where('is_active', true)->update(['is_active' => false]);
            $theme->update(['is_active' => true]);

            return $theme->fresh() ?? $theme;
        });

        $this->audit->record('theme.activated', 'theme', $activated->slug);

        return $activated;
    }

    public function uninstall(string $slug): void
    {
        if ($slug === self::DEFAULT_THEME) {
            throw new RuntimeException('قالب پیش‌فرض هسته قابل حذف نیست.');
        }

        $theme = Theme::query()->where('slug', $slug)->first();
        if ($theme !== null && $theme->is_active) {
            throw new RuntimeException("قالب فعال [{$slug}] قابل حذف نیست. ابتدا قالب دیگری را فعال کنید.");
        }

        $hasActiveChild = Theme::query()
            ->where('is_active', true)
            ->where('parent_slug', $slug)
            ->exists();
        if ($hasActiveChild) {
            throw new RuntimeException("قالب [{$slug}] والد قالب فعال فعلی است و قابل حذف نیست.");
        }

        $dir = $this->themePath($slug);
        if (is_dir($dir)) {
            File::deleteDirectory($dir);
        }

        if ($theme !== null) {
            $theme->delete();
        }

        $this->audit->record('theme.uninstalled', 'theme', $slug);
    }

    public function updateFromZip(string $slug, string $zipPath): Theme
    {
        $existing = Theme::query()->where('slug', $slug)->first();
        $wasActive = $existing !== null && $existing->is_active;
        $targetDir = $this->themePath($slug);
        $backupDir = null;

        if (is_dir($targetDir)) {
            $backupDir = storage_path('app/tmp-theme-backup-'.bin2hex(random_bytes(8)));
            File::copyDirectory($targetDir, $backupDir);
        }

        try {
            $updated = $this->installFromZip($zipPath);
            if ($updated->slug !== $slug) {
                throw new RuntimeException("شناسه قالب در بسته ({$updated->slug}) با قالب هدف ({$slug}) مطابقت ندارد.");
            }
            if ($wasActive) {
                $updated = $this->activate($updated->slug);
            }
            $this->audit->record('theme.updated', 'theme', $updated->slug, after: [
                'version' => $updated->version,
            ]);

            return $updated;
        } catch (Throwable $e) {
            if ($backupDir !== null && is_dir($backupDir)) {
                File::deleteDirectory($targetDir);
                File::ensureDirectoryExists(dirname($targetDir));
                File::moveDirectory($backupDir, $targetDir);
            }

            throw $e;
        } finally {
            if ($backupDir !== null && is_dir($backupDir)) {
                File::deleteDirectory($backupDir);
            }
        }
    }

    public function installFromZip(string $zipPath): Theme
    {
        if (! is_file($zipPath)) {
            throw new RuntimeException('فایل ZIP تم یافت نشد.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('باز کردن فایل ZIP امکان‌پذیر نیست.');
        }

        $tempDir = storage_path('app/tmp-theme-'.bin2hex(random_bytes(8)));

        try {
            if ($zip->numFiles > 2000) {
                throw new RuntimeException('تعداد فایل‌های داخل بسته از حد مجاز بیشتر است.');
            }

            $totalUncompressed = 0;
            $manifestIndex = null;
            $stripPrefix = '';

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (is_array($stat)) {
                    $totalUncompressed += $stat['size'];
                    if ($totalUncompressed > 52_428_800) {
                        throw new RuntimeException('حجم فایل‌های استخراج‌شده از سقف مجاز (۵۰ مگابایت) بیشتر است.');
                    }
                }

                $opsys = 0;
                $attr = 0;
                if ($zip->getExternalAttributesIndex($i, $opsys, $attr)) {
                    $mode = ($attr >> 16) & 0170000;
                    if ($mode === 0120000) {
                        throw new RuntimeException('فایل ZIP حاوی symlink غیرایمن است.');
                    }
                }

                $entryName = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if (str_contains($entryName, '..') || str_contains($entryName, "\0") || str_starts_with($entryName, '/')) {
                    throw new RuntimeException('فایل ZIP حاوی مسیر غیرایمن است.');
                }

                $base = strtolower(basename($entryName));
                if ($base === '.htaccess' || $base === '.user.ini') {
                    throw new RuntimeException('فایل پیکربندی وب‌سرور (.htaccess/.user.ini) در بسته مجاز نیست.');
                }

                if ($entryName === 'theme.json') {
                    $manifestIndex = $i;
                    $stripPrefix = '';
                } elseif ($manifestIndex === null && substr_count($entryName, '/') === 1 && str_ends_with($entryName, '/theme.json')) {
                    $manifestIndex = $i;
                    $stripPrefix = substr($entryName, 0, (int) strpos($entryName, '/') + 1);
                }
            }

            if ($manifestIndex === null) {
                throw new RuntimeException('فایل theme.json در بسته تم یافت نشد.');
            }

            $manifestRaw = $zip->getFromIndex($manifestIndex);
            /** @var mixed $decoded */
            $decoded = is_string($manifestRaw) ? json_decode($manifestRaw, true) : null;
            if (! is_array($decoded)) {
                throw new RuntimeException('ساختار theme.json نامعتبر است.');
            }

            $slug = is_string($decoded['id'] ?? null) ? $decoded['id'] : '';
            if (preg_match('/^[a-z0-9\-]+$/', $slug) !== 1) {
                throw new RuntimeException("شناسه تم [{$slug}] معتبر نیست.");
            }

            File::ensureDirectoryExists($tempDir);

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if ($stripPrefix !== '' && ! str_starts_with($entryName, $stripPrefix)) {
                    continue;
                }

                $relative = $stripPrefix !== '' ? substr($entryName, strlen($stripPrefix)) : $entryName;
                if ($relative === '' || str_ends_with($relative, '/')) {
                    continue;
                }

                $destFile = $tempDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
                File::ensureDirectoryExists(dirname($destFile));
                $contents = $zip->getFromIndex($i);
                if ($contents !== false) {
                    File::put($destFile, $contents);
                }
            }

            $targetDir = $this->themePath($slug);
            if (is_dir($targetDir)) {
                File::deleteDirectory($targetDir);
            }
            File::ensureDirectoryExists(dirname($targetDir));
            File::moveDirectory($tempDir, $targetDir);

            return $this->install($slug);
        } finally {
            $zip->close();
            if (is_dir($tempDir)) {
                File::deleteDirectory($tempDir);
            }
        }
    }
}
