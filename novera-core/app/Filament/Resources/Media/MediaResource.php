<?php

declare(strict_types=1);

namespace App\Filament\Resources\Media;

use App\Filament\Resources\Media\Pages\ManageMedia;
use App\Media\Actions\MediaManager;
use App\Media\Models\MediaFile;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RuntimeException;
use UnitEnum;

class MediaResource extends Resource
{
    protected static ?string $model = MediaFile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $navigationLabel = 'رسانه‌ها';

    protected static ?string $modelLabel = 'فایل رسانه';

    protected static ?string $pluralModelLabel = 'رسانه‌ها';

    protected static string|UnitEnum|null $navigationGroup = 'محتوا';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('عنوان'),
                TextInput::make('alt_text')
                    ->label('متن جایگزین (Alt)'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('path')
                    ->label('پیش‌نمایش')
                    ->disk('public')
                    ->square(),
                TextColumn::make('original_name')
                    ->label('نام فایل')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('mime_type')
                    ->label('نوع')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('size_bytes')
                    ->label('حجم (بایت)')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('تاریخ آپلود')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->action(function (MediaFile $record): void {
                        try {
                            app(MediaManager::class)->delete($record);
                            Notification::make()->title('فایل حذف شد.')->success()->send();
                        } catch (RuntimeException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMedia::route('/'),
        ];
    }
}
