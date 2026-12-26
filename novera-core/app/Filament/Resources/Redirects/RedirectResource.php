<?php

namespace App\Filament\Resources\Redirects;

use App\Filament\Resources\Redirects\Pages\ManageRedirects;
use App\SeoSearch\Models\Redirect;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?string $navigationLabel = 'تغییرمسیرها (۳۰۱/۳۰۲)';

    protected static ?string $modelLabel = 'تغییرمسیر';

    protected static ?string $pluralModelLabel = 'تغییرمسیرها';

    protected static string|UnitEnum|null $navigationGroup = 'سئو و جستجو';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('source_path')
                    ->label('مسیر مبدا')
                    ->required(),
                TextInput::make('target_path')
                    ->label('مسیر مقصد')
                    ->required(),
                TextInput::make('status_code')
                    ->label('کد وضعیت')
                    ->required()
                    ->numeric()
                    ->default(301),
                TextInput::make('hits')
                    ->label('تعداد ارجاع')
                    ->required()
                    ->numeric()
                    ->default(0),
                Toggle::make('is_active')
                    ->label('فعال')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('source_path')
                    ->label('مسیر مبدا')
                    ->searchable(),
                TextColumn::make('target_path')
                    ->label('مسیر مقصد')
                    ->searchable(),
                TextColumn::make('status_code')
                    ->label('کد وضعیت')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('hits')
                    ->label('تعداد ارجاع')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('فعال')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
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
            'index' => ManageRedirects::route('/'),
        ];
    }
}
