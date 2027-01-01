<?php

declare(strict_types=1);

namespace App\Ops\Http\Controllers;

use App\Ops\Actions\CreateSuperAdmin;
use App\Ops\Actions\EnvWriter;
use App\Ops\Actions\InstallerGuard;
use App\Ops\Actions\RequirementsChecker;
use App\PageBuilder\Actions\DocumentService;
use App\PageBuilder\Models\BuilderDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class InstallerController extends Controller
{
    public function __construct(
        private readonly RequirementsChecker $checker,
        private readonly InstallerGuard $guard,
    ) {}

    public function index(Request $request): RedirectResponse|View
    {
        if ($this->guard->isLocked()) {
            return redirect()->route('novera.home');
        }

        $result = $this->checker->check();
        $checkResult = $this->checker->getMessages($result);

        return view('ops.installer.requirements', [
            'ok' => $checkResult['ok'],
            'messages' => $checkResult['messages'],
            'php_version' => $result['php_version'],
            'db_ok' => $result['db_ok'],
        ]);
    }

    public function create(Request $request): RedirectResponse|View
    {
        if ($this->guard->isLocked()) {
            return redirect()->route('novera.home');
        }

        $result = $this->checker->check();
        if (! $result['ok']) {
            return redirect()->route('novera.installer.requirements')->with('error', 'Please fix requirements first.');
        }

        return view('ops.installer.database');
    }

    public function store(Request $request): RedirectResponse
    {
        if ($this->guard->isLocked()) {
            return redirect()->route('novera.home');
        }

        $validated = $request->validate([
            'db_connection' => ['required', 'in:mysql,pgsql,sqlite'],
            'db_host' => ['required_if:db_connection,mysql,pgsql', 'string', 'max:255'],
            'db_port' => ['required_if:db_connection,mysql,pgsql', 'numeric'],
            'db_database' => ['required', 'string', 'max:255'],
            'db_username' => ['required_if:db_connection,mysql,pgsql', 'string', 'max:255'],
            'db_password' => ['nullable', 'string'],
            'site_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255'],
            'admin_password' => ['required', 'string', 'min:8'],
            'locale' => ['required', 'in:fa,en'],
        ]);

        try {
            // Switch active DB connection in-process and verify before migrating
            $connection = (string) $validated['db_connection'];
            $resolvedDatabase = $this->configureRuntimeDatabase($connection, $validated);
            $validated['db_database'] = $resolvedDatabase;

            // Write .env safely and generate APP_KEY if empty
            $this->writeEnv($validated);

            DB::purge($connection);
            DB::connection($connection)->getPdo();

            // Run migrations & seeders
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--force' => true]);

            // Create Super Admin via shared action
            $admin = app(CreateSuperAdmin::class)->handle(
                email: (string) $validated['admin_email'],
                password: (string) $validated['admin_password'],
            );

            // Ensure an initial published home page exists so "/" returns 200 after install
            $this->ensureInitialHomePage(
                siteName: (string) $validated['site_name'],
                locale: (string) $validated['locale'],
                authorId: (int) $admin->id,
            );

            // Lock installer
            $this->guard->lock(app()->version());

            return redirect()->route('novera.home')->with('success', 'نصب با موفقیت انجام شد. سایت شما آماده است.');
        } catch (\PDOException) {
            return back()->withInput($request->except(['db_password', 'admin_password']))
                ->with('error', 'اتصال به پایگاه داده برقرار نشد. لطفاً اطلاعات اتصال را بررسی کنید.');
        } catch (\Throwable) {
            return back()->withInput($request->except(['db_password', 'admin_password']))
                ->with('error', 'خطا در نصب رخ داد. لطفاً لاگ سیستم و تنظیمات هاست را بررسی کنید.');
        }
    }

    /**
     * @param  array<string, string|null>  $data
     */
    private function configureRuntimeDatabase(string $connection, array $data): string
    {
        config(['database.default' => $connection]);

        if ($connection === 'sqlite') {
            $rawPath = trim((string) $data['db_database']);
            if ($rawPath === ':memory:') {
                config(["database.connections.{$connection}.database" => ':memory:']);

                return ':memory:';
            }

            if (str_contains($rawPath, '..') || str_contains($rawPath, "\0")) {
                throw new \InvalidArgumentException('مسیر فایل پایگاه داده SQLite نامعتبر است.');
            }

            $dbPath = $this->resolveSafeSqlitePath($rawPath);
            $dbDir = dirname($dbPath);
            if (! is_dir($dbDir)) {
                mkdir($dbDir, 0775, true);
            }
            if (! is_file($dbPath)) {
                touch($dbPath);
            }
            config(["database.connections.{$connection}.database" => $dbPath]);

            return $dbPath;
        }

        $databaseName = (string) $data['db_database'];
        config([
            "database.connections.{$connection}.host" => (string) ($data['db_host'] ?? '127.0.0.1'),
            "database.connections.{$connection}.port" => (string) ($data['db_port'] ?? ($connection === 'pgsql' ? '5432' : '3306')),
            "database.connections.{$connection}.database" => $databaseName,
            "database.connections.{$connection}.username" => (string) ($data['db_username'] ?? ''),
            "database.connections.{$connection}.password" => (string) ($data['db_password'] ?? ''),
        ]);

        return $databaseName;
    }

    /**
     * @param  array<string, string|null>  $data
     */
    private function writeEnv(array $data): void
    {
        $envPath = base_path('.env');
        $examplePath = base_path('.env.example');

        if (! is_file($envPath)) {
            if (is_file($examplePath)) {
                copy($examplePath, $envPath);
            } else {
                file_put_contents($envPath, '');
            }
        }

        $values = [
            'APP_NAME' => (string) ($data['site_name'] ?? 'Novera CMS'),
            'APP_LOCALE' => (string) ($data['locale'] ?? 'fa'),
            'APP_DEBUG' => 'false',
            'SESSION_DRIVER' => 'file',
            'CACHE_STORE' => 'file',
            'DB_CONNECTION' => (string) $data['db_connection'],
            'DB_DATABASE' => (string) $data['db_database'],
        ];

        if ((string) config('app.key', '') === '') {
            $values['APP_KEY'] = 'base64:'.base64_encode(random_bytes(32));
            config(['app.key' => $values['APP_KEY']]);
        }

        if ($data['db_connection'] !== 'sqlite') {
            $values['DB_HOST'] = (string) ($data['db_host'] ?? '127.0.0.1');
            $values['DB_PORT'] = (string) ($data['db_port'] ?? ($data['db_connection'] === 'pgsql' ? '5432' : '3306'));
            $values['DB_USERNAME'] = (string) ($data['db_username'] ?? '');
            $values['DB_PASSWORD'] = (string) ($data['db_password'] ?? '');
        }

        app(EnvWriter::class)->set($envPath, $values);
    }

    private function ensureInitialHomePage(string $siteName, string $locale, int $authorId): void
    {
        $exists = BuilderDocument::query()
            ->where('slug', 'home')
            ->where('locale', $locale)
            ->exists();

        if ($exists) {
            return;
        }

        $documents = app(DocumentService::class);
        $home = $documents->create(
            title: $siteName,
            docType: 'page',
            locale: $locale,
            slug: 'home',
            initialPayload: [
                'schema_version' => 1,
                'type' => 'page',
                'sections' => [[
                    'id' => 'welcome',
                    'type' => 'section',
                    'style' => ['padding_block' => ['desktop' => 64, 'mobile' => 32]],
                    'children' => [[
                        'id' => 'welcome_box',
                        'type' => 'container',
                        'settings' => ['layout' => 'stack', 'gap' => 16],
                        'children' => [
                            ['id' => 'welcome_heading', 'type' => 'heading', 'settings' => ['text' => $siteName, 'level' => 1]],
                            ['id' => 'welcome_text', 'type' => 'rich_text', 'settings' => ['html' => $locale === 'en'
                                ? '<p>Your Novera CMS site is ready. Open the admin panel to edit this page.</p>'
                                : '<p>سایت شما با نوورا CMS آماده است. برای ویرایش این صفحه وارد پنل مدیریت شوید.</p>']],
                            ['id' => 'welcome_cta', 'type' => 'button', 'settings' => ['label' => $locale === 'en' ? 'Open Admin Panel' : 'ورود به پنل مدیریت', 'url' => '/admin', 'target' => '_self']],
                        ],
                    ]],
                ]],
            ],
            authorId: $authorId,
        );

        $documents->publish($home, (string) $authorId);
    }

    private function resolveSafeSqlitePath(string $rawPath): string
    {
        $normalized = str_replace('\\', '/', $rawPath);
        $allowedRoots = [
            rtrim(str_replace('\\', '/', database_path()), '/'),
            rtrim(str_replace('\\', '/', storage_path()), '/'),
        ];

        $isAbsolute = str_starts_with($normalized, '/') || preg_match('/^[a-zA-Z]:\//', $normalized) === 1;
        $candidate = $isAbsolute ? $normalized : $allowedRoots[0].'/'.ltrim($normalized, '/');

        foreach ($allowedRoots as $root) {
            if ($candidate === $root || str_starts_with($candidate, $root.'/')) {
                return $candidate;
            }
        }

        throw new \InvalidArgumentException('فایل SQLite باید داخل پوشه database یا storage باشد.');
    }
}
