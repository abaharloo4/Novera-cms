<?php

declare(strict_types=1);

namespace App\Filament\Resources\Menus;

use App\Content\Models\Menu;
use App\Filament\Resources\Menus\Pages\ManageMenus;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class MenuResource extends Resource
{
    protected static ?string $model = Menu::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static ?string $navigationLabel = 'منوها';

    protected static ?string $modelLabel = 'منو';

    protected static ?string $pluralModelLabel = 'منوها';

    protected static string|UnitEnum|null $navigationGroup = 'محتوا';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('نام منو')
                    ->required(),
                TextInput::make('slug')
                    ->label('شناسه')
                    ->required(),
                Select::make('location')
                    ->label('جایگاه')
                    ->options([
                        'header' => 'هدر اصلی',
                        'footer' => 'فوتر',
                        'sidebar' => 'سایدبار',
                    ])
                    ->default('header')
                    ->required(),
                Repeater::make('items')
                    ->relationship('items')
                    ->label('آیتم‌های منو')
                    ->schema([
                        TextInput::make('label')
                            ->label('عنوان لینک')
                            ->required(),
                        TextInput::make('url')
                            ->label('نشانی (URL)')
                            ->required(),
                        Select::make('target')
                            ->label('باز شدن در')
                            ->options([
                                '_self' => 'همان صفحه',
                                '_blank' => 'تب جدید',
                            ])
                            ->default('_self')
                            ->required(),
                        TextInput::make('sort_order')
                            ->label('ترتیب')
                            ->numeric()
                            ->default(0),
                    ])
                    ->columns(4)
                    ->orderColumn('sort_order')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('نام منو')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('location')
                    ->label('جایگاه')
                    ->badge(),
                TextColumn::make('items_count')
                    ->label('آیتم‌ها')
                    ->counts('items'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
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
            'index' => ManageMenus::route('/'),
        ];
    }
}
