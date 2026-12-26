<?php

namespace App\Filament\Resources\PostTypes;

use App\Content\Models\PostType;
use App\Filament\Resources\PostTypes\Pages\ManagePostTypes;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PostTypeResource extends Resource
{
    protected static ?string $model = PostType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'انواع محتوا';

    protected static ?string $modelLabel = 'نوع محتوا';

    protected static ?string $pluralModelLabel = 'انواع محتوا';

    protected static string|UnitEnum|null $navigationGroup = 'محتوا';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('slug')
                    ->label('شناسه')
                    ->required(),
                TextInput::make('singular_label')
                    ->label('نام مفرد')
                    ->required(),
                TextInput::make('plural_label')
                    ->label('نام جمع')
                    ->required(),
                TextInput::make('icon')
                    ->label('آیکون'),
                Toggle::make('is_system')
                    ->label('سیستمی')
                    ->required(),
                Toggle::make('is_public')
                    ->label('عمومی')
                    ->required(),
                Toggle::make('has_archive')
                    ->label('دارای آرشیو')
                    ->required(),
                Textarea::make('supports_json')
                    ->label('پشتیبانی‌ها')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('slug')
                    ->label('شناسه')
                    ->searchable(),
                TextColumn::make('singular_label')
                    ->label('نام مفرد')
                    ->searchable(),
                TextColumn::make('plural_label')
                    ->label('نام جمع')
                    ->searchable(),
                TextColumn::make('icon')
                    ->label('آیکون')
                    ->searchable(),
                IconColumn::make('is_system')
                    ->label('سیستمی')
                    ->boolean(),
                IconColumn::make('is_public')
                    ->label('عمومی')
                    ->boolean(),
                IconColumn::make('has_archive')
                    ->label('آرشیو')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('ایجاد')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('به‌روزرسانی')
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
            'index' => ManagePostTypes::route('/'),
        ];
    }
}
