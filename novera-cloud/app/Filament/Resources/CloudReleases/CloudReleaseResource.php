<?php

declare(strict_types=1);

namespace App\Filament\Resources\CloudReleases;

use App\Cloud\Models\CloudRelease;
use App\Filament\Resources\CloudReleases\Pages\ManageCloudReleases;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CloudReleaseResource extends Resource
{
    protected static ?string $model = CloudRelease::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBoxArrowDown;

    protected static ?string $navigationLabel = 'انتشارها و آپدیت‌ها';

    protected static ?string $modelLabel = 'نسخه انتشار';

    protected static ?string $pluralModelLabel = 'انتشارها';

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
                TextColumn::make('product.name')->label('محصول')->searchable(),
                TextColumn::make('version')->label('نسخه')->badge()->color('success'),
                TextColumn::make('min_core_version')->label('حداقل هسته'),
                TextColumn::make('sha256')->label('SHA-256')->limit(16)->copyable(),
                TextColumn::make('key_id')->label('کلید امضا')->badge()->color('gray'),
                TextColumn::make('released_at')->label('زمان انتشار')->dateTime()->sortable(),
            ])
            ->recordActions([
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCloudReleases::route('/'),
        ];
    }
}
