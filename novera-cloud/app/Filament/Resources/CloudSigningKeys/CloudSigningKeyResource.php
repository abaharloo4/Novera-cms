<?php

declare(strict_types=1);

namespace App\Filament\Resources\CloudSigningKeys;

use App\Cloud\Models\CloudSigningKey;
use App\Filament\Resources\CloudSigningKeys\Pages\ManageCloudSigningKeys;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CloudSigningKeyResource extends Resource
{
    protected static ?string $model = CloudSigningKey::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'کلیدهای امضا';

    protected static ?string $modelLabel = 'کلید امضا';

    protected static ?string $pluralModelLabel = 'کلیدهای امضا';

    protected static string|UnitEnum|null $navigationGroup = 'امنیت کلود';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('key_id')->label('شناسه کلید')->badge()->searchable(),
                TextColumn::make('algorithm')->label('الگوریتم')->badge()->color('gray'),
                IconColumn::make('is_active')->label('فعال')->boolean(),
                TextColumn::make('created_at')->label('ایجاد')->dateTime()->sortable(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCloudSigningKeys::route('/'),
        ];
    }
}
