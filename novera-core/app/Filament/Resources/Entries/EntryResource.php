<?php

declare(strict_types=1);

namespace App\Filament\Resources\Entries;

use App\Content\Actions\CustomFieldManager;
use App\Content\Models\Entry;
use App\Content\Models\FieldDefinition;
use App\Content\Models\PostType;
use App\Filament\Resources\Entries\Pages\CreateEntry;
use App\Filament\Resources\Entries\Pages\EditEntry;
use App\Filament\Resources\Entries\Pages\ListEntries;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class EntryResource extends Resource
{
    protected static ?string $model = Entry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'نوشته‌ها و محتوا';

    protected static ?string $modelLabel = 'نوشته';

    protected static ?string $pluralModelLabel = 'نوشته‌ها';

    protected static string|UnitEnum|null $navigationGroup = 'محتوا';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('تنظیمات انتشار')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('post_type_id')
                            ->label('نوع محتوا')
                            ->relationship('postType', 'singular_label')
                            ->required()
                            ->live(),
                        Select::make('status')
                            ->label('وضعیت')
                            ->options([
                                'draft' => 'پیش‌نویس',
                                'published' => 'منتشرشده',
                                'scheduled' => 'زمان‌بندی‌شده',
                            ])
                            ->default('draft')
                            ->required(),
                        DateTimePicker::make('published_at')
                            ->label('تاریخ انتشار'),
                    ]),
                Section::make('محتوای نوشته')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('translations_data.fa.title')
                            ->label('عنوان')
                            ->required(),
                        TextInput::make('translations_data.fa.slug')
                            ->label('نامک (آدرس)')
                            ->required(),
                        Textarea::make('translations_data.fa.excerpt')
                            ->label('خلاصه')
                            ->rows(3)
                            ->columnSpanFull(),
                        RichEditor::make('translations_data.fa.content_html')
                            ->label('محتوای کامل')
                            ->columnSpanFull(),
                    ]),
                Section::make('فیلدهای سفارشی')
                    ->columnSpanFull()
                    ->visible(fn (Get $get): bool => count(self::resolveFieldComponents($get('post_type_id'))) > 0)
                    ->schema(fn (Get $get): array => self::resolveFieldComponents($get('post_type_id'))),
            ]);
    }

    /**
     * @return list<Field>
     */
    private static function resolveFieldComponents(mixed $postTypeId): array
    {
        if (! is_numeric($postTypeId)) {
            return [];
        }

        $postType = PostType::query()->find((int) $postTypeId);
        if ($postType === null) {
            return [];
        }

        $definitions = app(CustomFieldManager::class)->definitionsFor($postType);
        $components = [];

        foreach ($definitions as $field) {
            $components[] = self::mapFieldComponent($field);
        }

        return $components;
    }

    private static function mapFieldComponent(FieldDefinition $field): Field
    {
        $path = "translations_data.fa.custom_fields.{$field->key}";

        $component = match ($field->type) {
            'textarea' => Textarea::make($path)->rows(3),
            'number' => TextInput::make($path)->numeric(),
            'boolean' => Toggle::make($path),
            'date' => DatePicker::make($path),
            'select' => Select::make($path)->options(
                is_array($field->options_json['choices'] ?? null) ? $field->options_json['choices'] : []
            ),
            default => TextInput::make($path),
        };

        $component->label($field->label);

        if ($field->is_required) {
            $component->required();
        }

        return $component;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('title_fa')
                    ->label('عنوان')
                    ->state(fn (Entry $record): string => $record->translation('fa')->title ?? 'بدون عنوان')
                    ->searchable(query: function ($query, string $search): void {
                        $query->whereHas('translations', fn ($q) => $q->where('title', 'like', "%{$search}%"));
                    }),
                TextColumn::make('postType.singular_label')
                    ->label('نوع محتوا')
                    ->badge(),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'published' => 'منتشرشده',
                        'scheduled' => 'زمان‌بندی‌شده',
                        default => 'پیش‌نویس',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'published' => 'success',
                        'scheduled' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('published_at')
                    ->label('انتشار')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('post_type_id')
                    ->label('نوع محتوا')
                    ->relationship('postType', 'singular_label'),
                SelectFilter::make('status')
                    ->label('وضعیت')
                    ->options([
                        'draft' => 'پیش‌نویس',
                        'published' => 'منتشرشده',
                        'scheduled' => 'زمان‌بندی‌شده',
                    ]),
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
            'index' => ListEntries::route('/'),
            'create' => CreateEntry::route('/create'),
            'edit' => EditEntry::route('/{record}/edit'),
        ];
    }
}
