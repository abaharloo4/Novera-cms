<?php

declare(strict_types=1);

namespace App\Filament\Resources\CloudLicenses\Pages;

use App\Cloud\Actions\LicenseIssuer;
use App\Cloud\Models\CloudProduct;
use App\Filament\Resources\CloudLicenses\CloudLicenseResource;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

class ManageCloudLicenses extends ManageRecords
{
    protected static string $resource = CloudLicenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('issue_license')
                ->label('صدور لایسنس جدید')
                ->icon(Heroicon::OutlinedPlusCircle)
                ->form([
                    TextInput::make('customer_email')
                        ->label('ایمیل مشتری')
                        ->email()
                        ->required(),
                    CheckboxList::make('entitlements')
                        ->label('محصولات مجاز')
                        ->options(fn (): array => CloudProduct::query()->pluck('name', 'slug')->all())
                        ->required(),
                    TextInput::make('seat_limit')
                        ->label('تعداد دامنه مجاز')
                        ->numeric()
                        ->default(1)
                        ->minValue(1)
                        ->required(),
                    DateTimePicker::make('expires_at')
                        ->label('تاریخ انقضا (اختیاری)'),
                ])
                ->action(function (array $data): void {
                    /** @var list<string> $entitlements */
                    $entitlements = is_array($data['entitlements'] ?? null) ? array_values($data['entitlements']) : [];
                    $expiresAt = is_string($data['expires_at'] ?? null) ? Carbon::parse($data['expires_at']) : null;

                    $issued = app(LicenseIssuer::class)->issueLicense(
                        customerEmail: (string) $data['customer_email'],
                        entitlements: $entitlements,
                        seatLimit: (int) ($data['seat_limit'] ?? 1),
                        expiresAt: $expiresAt,
                    );

                    Notification::make()
                        ->title('لایسنس جدید صادر شد (فقط یک‌بار نمایش داده می‌شود)')
                        ->body("کلید لایسنس: {$issued['raw_key']}")
                        ->success()
                        ->persistent()
                        ->send();
                }),
        ];
    }
}
