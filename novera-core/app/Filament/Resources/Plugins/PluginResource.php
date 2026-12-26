<?php

declare(strict_types=1);

namespace App\Filament\Resources\Plugins;

use App\Filament\Concerns\ChecksRbacPermission;
use App\Filament\Resources\Plugins\Pages\ManagePlugins;
use App\Plugins\Actions\LicenseClient;
use App\Plugins\Actions\PluginManager;
use App\Plugins\Models\Plugin;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RuntimeException;
use UnitEnum;

class PluginResource extends Resource
{
    use ChecksRbacPermission;

    protected static function requiredPermissionPrefix(): string
    {
        return 'plugins';
    }

    protected static ?string $model = Plugin::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static ?string $navigationLabel = 'افزونه‌ها';

    protected static ?string $modelLabel = 'افزونه';

    protected static ?string $pluralModelLabel = 'افزونه‌ها';

    protected static string|UnitEnum|null $navigationGroup = 'سیستم';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('نام افزونه')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('شناسه')
                    ->badge()
                    ->searchable(),
                TextColumn::make('version')
                    ->label('نسخه')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'فعال',
                        'installed' => 'نصب‌شده',
                        'disabled' => 'غیرفعال',
                        'auto_disabled' => 'تعلیق خودکار',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'installed' => 'gray',
                        'disabled' => 'warning',
                        'auto_disabled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('license_status')
                    ->label('لایسنس')
                    ->state(function (Plugin $record): string {
                        $productId = $record->manifest_json['license_product_id'] ?? null;
                        if (! is_string($productId) || $productId === '') {
                            return 'رایگان';
                        }

                        $token = app(LicenseClient::class)->getCachedToken($productId);
                        if ($token === null) {
                            return 'نیاز به لایسنس';
                        }

                        if ($token->expires_at !== null && $token->expires_at->isPast()) {
                            return 'منقضی‌شده';
                        }

                        return 'معتبر';
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'رایگان' => 'gray',
                        'معتبر' => 'success',
                        'منقضی‌شده', 'نیاز به لایسنس' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('error_count')
                    ->label('خطاها')
                    ->numeric()
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('activate')
                    ->label('فعال‌سازی')
                    ->icon(Heroicon::OutlinedPlay)
                    ->color('success')
                    ->visible(fn (Plugin $record): bool => $record->status !== 'active')
                    ->action(function (Plugin $record): void {
                        try {
                            app(PluginManager::class)->activate($record);
                            Notification::make()->title('افزونه با موفقیت فعال شد.')->success()->send();
                        } catch (RuntimeException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('deactivate')
                    ->label('غیرفعال‌سازی')
                    ->icon(Heroicon::OutlinedPause)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Plugin $record): bool => $record->status === 'active')
                    ->action(function (Plugin $record): void {
                        app(PluginManager::class)->deactivate($record);
                        Notification::make()->title('افزونه غیرفعال شد.')->warning()->send();
                    }),
                Action::make('activate_license')
                    ->label('فعال‌سازی لایسنس')
                    ->icon(Heroicon::OutlinedKey)
                    ->color('info')
                    ->visible(fn (Plugin $record): bool => is_string($record->manifest_json['license_product_id'] ?? null)
                        && $record->manifest_json['license_product_id'] !== '')
                    ->form([
                        TextInput::make('license_key')
                            ->label('کلید لایسنس')
                            ->placeholder('NVR-XXXX-XXXX-XXXX')
                            ->required(),
                    ])
                    ->action(function (Plugin $record, array $data): void {
                        $productId = (string) ($record->manifest_json['license_product_id'] ?? '');
                        $domain = request()->getHost() ?: 'localhost';

                        try {
                            app(LicenseClient::class)->activateWithCloud(
                                productId: $productId,
                                licenseKey: (string) $data['license_key'],
                                domain: $domain,
                            );
                            Notification::make()->title('لایسنس با موفقیت فعال و ذخیره شد.')->success()->send();
                        } catch (RuntimeException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('check_update')
                    ->label('بررسی آپدیت')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('gray')
                    ->visible(fn (Plugin $record): bool => is_string($record->manifest_json['license_product_id'] ?? null)
                        && $record->manifest_json['license_product_id'] !== '')
                    ->action(function (Plugin $record): void {
                        $productId = (string) ($record->manifest_json['license_product_id'] ?? '');

                        try {
                            $release = app(LicenseClient::class)->checkLatestRelease($productId);
                            $latest = (string) ($release['version'] ?? $record->version);
                            if (version_compare($latest, $record->version, '>')) {
                                Notification::make()
                                    ->title("نسخه جدید {$latest} در دسترس است")
                                    ->body((string) ($release['changelog'] ?? 'از پرتال مشتریان فایل جدید را دریافت کنید.'))
                                    ->info()
                                    ->send();
                            } else {
                                Notification::make()->title('افزونه شما به آخرین نسخه به‌روز است.')->success()->send();
                            }
                        } catch (RuntimeException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                DeleteAction::make()
                    ->visible(fn (Plugin $record): bool => $record->status !== 'active')
                    ->using(function (Plugin $record): bool {
                        app(PluginManager::class)->uninstall($record, purgeData: false);

                        return true;
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePlugins::route('/'),
        ];
    }
}
