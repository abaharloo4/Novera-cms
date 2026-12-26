<?php

declare(strict_types=1);

namespace App\Filament\Resources\BuilderDocuments;

use App\Filament\Concerns\ChecksRbacPermission;
use App\Filament\Resources\BuilderDocuments\Pages\ManageBuilderDocuments;
use App\PageBuilder\Models\BuilderDocument;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BuilderDocumentResource extends Resource
{
    use ChecksRbacPermission;

    protected static function requiredPermissionPrefix(): string
    {
        return 'builder';
    }

    protected static ?string $model = BuilderDocument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'صفحات (صفحه‌ساز)';

    protected static ?string $modelLabel = 'صفحه';

    protected static ?string $pluralModelLabel = 'صفحات';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('عنوان')
                    ->required(),
                TextInput::make('slug')
                    ->label('نامک (Slug)')
                    ->required(),
                Select::make('doc_type')
                    ->label('نوع سند')
                    ->options([
                        'page' => 'برگه',
                        'landing' => 'لندینگ',
                        'system' => 'صفحه سیستمی',
                    ])
                    ->default('page')
                    ->required(),
                Select::make('status')
                    ->label('وضعیت')
                    ->options(['draft' => 'پیش‌نویس', 'published' => 'منتشرشده'])
                    ->default('draft')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('عنوان')->searchable(),
                TextColumn::make('slug')->label('نامک')->searchable(),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'published' ? 'منتشرشده' : 'پیش‌نویس')
                    ->color(fn (string $state): string => $state === 'published' ? 'success' : 'gray'),
                TextColumn::make('updated_at')->label('آخرین ویرایش')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('visual_editor')
                    ->label('ویرایش در صفحه‌ساز')
                    ->icon(Heroicon::OutlinedPaintBrush)
                    ->url(static fn (BuilderDocument $record): string => route('novera.builder.edit', $record))
                    ->openUrlInNewTab(),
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
            'index' => ManageBuilderDocuments::route('/'),
        ];
    }
}
