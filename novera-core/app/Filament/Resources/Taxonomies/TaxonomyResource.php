<?php

declare(strict_types=1);

namespace App\Filament\Resources\Taxonomies;

use App\Content\Models\PostType;
use App\Content\Models\Taxonomy;
use App\Filament\Resources\Taxonomies\Pages\ManageTaxonomies;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TaxonomyResource extends Resource
{
    protected static ?string $model = Taxonomy::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $navigationLabel = 'دسته‌بندی و برچسب';

    protected static ?string $modelLabel = 'طبقه‌بندی';

    protected static ?string $pluralModelLabel = 'طبقه‌بندی‌ها';

    protected static string|UnitEnum|null $navigationGroup = 'محتوا';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('label')
                    ->label('عنوان')
                    ->required(),
                TextInput::make('slug')
                    ->label('شناسه')
                    ->required(),
                Select::make('post_types_json')
                    ->label('انواع محتوای متصل')
                    ->multiple()
                    ->options(fn (): array => PostType::query()->pluck('singular_label', 'slug')->all()),
                Toggle::make('is_hierarchical')
                    ->label('سلسله‌مراتبی (مانند دسته‌بندی)'),
                Toggle::make('is_system')
                    ->label('سیستمی'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')
                    ->label('عنوان')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('شناسه')
                    ->badge()
                    ->searchable(),
                TextColumn::make('post_types_json')
                    ->label('انواع محتوا')
                    ->badge(),
                IconColumn::make('is_hierarchical')
                    ->label('سلسله‌مراتبی')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Taxonomy $record): bool => ! $record->is_system),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTaxonomies::route('/'),
        ];
    }
}
