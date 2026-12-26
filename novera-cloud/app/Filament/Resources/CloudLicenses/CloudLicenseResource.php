<?php

declare(strict_types=1);

namespace App\Filament\Resources\CloudLicenses;

use App\Cloud\Models\CloudLicense;
use App\Filament\Resources\CloudLicenses\Pages\ManageCloudLicenses;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CloudLicenseResource extends Resource
{
    protected static ?string $model = CloudLicense::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'لایسنس‌ها';

    protected static ?string $modelLabel = 'لایسنس';

    protected static ?string $pluralModelLabel = 'لایسنس‌ها';

    protected static string|UnitEnum|null $navigationGroup = 'مدیریت کلود';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('license_key_prefix')->label('پیشوند کلید')->badge()->searchable(),
                TextColumn::make('customer_email')->label('ایمیل مشتری')->searchable()->sortable(),
                TextColumn::make('entitlements_json')->label('محصولات مجاز')->badge(),
                TextColumn::make('seat_limit')->label('سقف دامنه')->numeric(),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'فعال',
                        'revoked' => 'لغوشده',
                        'expired' => 'منقضی‌شده',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'revoked' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('expires_at')->label('انقضا')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->label('لغو لایسنس')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (CloudLicense $record): bool => $record->status === 'active')
                    ->action(function (CloudLicense $record): void {
                        $record->update(['status' => 'revoked']);
                        Notification::make()->title('لایسنس لغو شد.')->warning()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCloudLicenses::route('/'),
        ];
    }
}
