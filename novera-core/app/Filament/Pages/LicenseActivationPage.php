<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Core\Actions\RbacManager;
use App\Models\User;
use App\Plugins\Actions\LicenseClient;
use App\Plugins\Models\LicenseTokenCache;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use RuntimeException;
use UnitEnum;

final class LicenseActivationPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'فعالسازی لایسنس';

    protected static ?string $title = 'فعالسازی و مدیریت لایسنس‌ها';

    protected static string|UnitEnum|null $navigationGroup = 'سیستم';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.license-activation';

    public string $productId = 'builder-pro';

    public string $licenseKey = '';

    public string $domain = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        return $user->hasRole(RbacManager::SUPER_ADMIN_SLUG) || $user->hasPermission('plugins.view');
    }

    public function mount(): void
    {
        $this->domain = LicenseClient::canonicalDomain(request()->getHost() ?: 'localhost');
    }

    public function activate(): void
    {
        $user = auth()->user();
        abort_unless(
            $user instanceof User && ($user->hasRole(RbacManager::SUPER_ADMIN_SLUG) || $user->hasPermission('plugins.manage')),
            403,
        );

        $this->validate([
            'productId' => ['required', 'string', 'max:100'],
            'licenseKey' => ['required', 'string', 'max:120'],
            'domain' => ['required', 'string', 'max:190'],
        ], [
            'productId.required' => 'انتخاب محصول الزامی است.',
            'licenseKey.required' => 'وارد کردن کلید لایسنس الزامی است.',
            'domain.required' => 'آدرس دامنه الزامی است.',
        ]);

        try {
            app(LicenseClient::class)->activateWithCloud(
                productId: trim($this->productId),
                licenseKey: trim($this->licenseKey),
                domain: trim($this->domain),
            );

            $this->licenseKey = '';

            Notification::make()
                ->title('لایسنس با موفقیت روی این دامنه فعال و ذخیره شد.')
                ->success()
                ->send();
        } catch (RuntimeException $e) {
            Notification::make()
                ->title($e->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * @return Collection<int, LicenseTokenCache>
     */
    public function getCachedLicensesProperty(): Collection
    {
        return LicenseTokenCache::query()->orderBy('product_id')->get();
    }

    public function getCloudUrlProperty(): string
    {
        return rtrim((string) config('services.novera_cloud.url', 'https://cloud.novera.ir'), '/');
    }
}
