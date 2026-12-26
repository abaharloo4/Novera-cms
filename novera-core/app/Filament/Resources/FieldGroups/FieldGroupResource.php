<?php

declare(strict_types=1);

namespace App\Filament\Resources\FieldGroups;

use App\Content\Models\FieldGroup;
use App\Content\Models\PostType;
use App\Filament\Resources\FieldGroups\Pages\ManageFieldGroups;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class FieldGroupResource extends Resource
{
    protected static ?string $model = FieldGroup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquaresPlus;

    protected static ?string $navigationLabel = 'فیلدهای سفارشی';

    protected static ?string $modelLabel = 'گروه فیلد';

    protected static ?string $pluralModelLabel = 'گروه‌های فیلد';

    protected static string|UnitEnum|null $navigationGroup = 'محتوا';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('عنوان گروه')
                    ->required(),
                TextInput::make('slug')
                    ->label('شناسه')
                    ->required(),
                Select::make('target_post_types_json')
                    ->label('انواع محتوای هدف')
                    ->multiple()
                    ->options(fn (): array => PostType::query()->pluck('singular_label', 'slug')->all())
                    ->required(),
                TextInput::make('sort_order')
                    ->label('ترتیب')
                    ->numeric()
                    ->default(0),
                Repeater::make('fields')
                    ->relationship('fields')
                    ->label('فیلدها')
                    ->schema([
                        TextInput::make('key')
                            ->label('کلید')
                            ->required(),
                        TextInput::make('label')
                            ->label('برچسب')
                            ->required(),
                        Select::make('type')
                            ->label('نوع')
                            ->options([
                                'text' => 'متن کوتاه',
                                'textarea' => 'متن بلند',
                                'number' => 'عدد',
                                'boolean' => 'بله/خیر',
                                'date' => 'تاریخ',
                                'select' => 'انتخابی',
                            ])
                            ->default('text')
                            ->required(),
                        Toggle::make('is_required')
                            ->label('اجباری'),
                        Toggle::make('is_filterable')
                            ->label('قابل فیلتر'),
                        TextInput::make('sort_order')
                            ->label('ترتیب')
                            ->numeric()
                            ->default(0),
                    ])
                    ->columns(3)
                    ->orderColumn('sort_order')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('عنوان گروه')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('شناسه')
                    ->badge()
                    ->searchable(),
                TextColumn::make('target_post_types_json')
                    ->label('انواع محتوا')
                    ->badge(),
                TextColumn::make('fields_count')
                    ->label('تعداد فیلدها')
                    ->counts('fields'),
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
            'index' => ManageFieldGroups::route('/'),
        ];
    }
}
