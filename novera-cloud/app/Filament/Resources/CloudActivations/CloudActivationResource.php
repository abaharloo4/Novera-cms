<?php

declare(strict_types=1);

namespace App\Filament\Resources\CloudActivations;

use App\Cloud\Models\CloudActivation;
use App\Filament\Resources\CloudActivations\Pages\ManageCloudActivations;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CloudActivationResource extends Resource
{
    protected static ?string $model = CloudActivation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?string $navigationLabel = 'دامنه‌های فعال';

    protected static ?string $modelLabel = 'فعالسازی دامنه';

    protected static ?string $pluralModelLabel = 'دامنه‌های فعال';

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
                TextColumn::make('license.customer_email')->label('ایمیل مشتری')->searchable(),
                TextColumn::make('license.license_key_prefix')->label('پیشوند کلید')->badge(),
                TextColumn::make('domain')->label('دامنه')->searchable()->sortable(),
                IconColumn::make('is_staging')->label('تست/استیجینگ')->boolean(),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'active' ? 'فعال' : 'آزادشده')
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'gray'),
                TextColumn::make('last_seen_at')->label('آخرین بررسی')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('deactivate')
                    ->label('آزادسازی دامنه')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (CloudActivation $record): bool => $record->status === 'active')
                    ->action(function (CloudActivation $record): void {
                        $record->update(['status' => 'deactivated']);
                        Notification::make()->title('دامنه غیرفعال و آزاد شد.')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCloudActivations::route('/'),
        ];
    }
}
