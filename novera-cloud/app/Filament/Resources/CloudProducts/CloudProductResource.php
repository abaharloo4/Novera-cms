<?php

declare(strict_types=1);

namespace App\Filament\Resources\CloudProducts;

use App\Cloud\Models\CloudProduct;
use App\Filament\Resources\CloudProducts\Pages\ManageCloudProducts;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CloudProductResource extends Resource
{
    protected static ?string $model = CloudProduct::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?string $navigationLabel = 'محصولات تجاری';

    protected static ?string $modelLabel = 'محصول';

    protected static ?string $pluralModelLabel = 'محصولات';

    protected static string|UnitEnum|null $navigationGroup = 'مدیریت کلود';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('slug')
                    ->label('شناسه محصول')
                    ->required(),
                TextInput::make('name')
                    ->label('نام محصول')
                    ->required(),
                TextInput::make('latest_version')
                    ->label('آخرین نسخه')
                    ->default('1.0.0')
                    ->required(),
                TextInput::make('min_core_version')
                    ->label('حداقل نسخه هسته')
                    ->default('0.1.0')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('نام')->searchable()->sortable(),
                TextColumn::make('slug')->label('شناسه')->badge(),
                TextColumn::make('latest_version')->label('آخرین نسخه')->badge()->color('success'),
                TextColumn::make('min_core_version')->label('حداقل هسته'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCloudProducts::route('/'),
        ];
    }
}
