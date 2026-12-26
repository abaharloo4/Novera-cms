<?php

declare(strict_types=1);

namespace App\Filament\Resources\Themes;

use App\Filament\Concerns\ChecksRbacPermission;
use App\Filament\Resources\Themes\Pages\ManageThemes;
use App\Themes\Actions\ThemeManager;
use App\Themes\Models\Theme;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RuntimeException;
use UnitEnum;

class ThemeResource extends Resource
{
    use ChecksRbacPermission;

    protected static function requiredPermissionPrefix(): string
    {
        return 'themes';
    }

    protected static ?string $model = Theme::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static ?string $navigationLabel = 'قالب‌ها';

    protected static ?string $modelLabel = 'قالب';

    protected static ?string $pluralModelLabel = 'قالب‌ها';

    protected static string|UnitEnum|null $navigationGroup = 'سیستم';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('نام قالب')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('شناسه')
                    ->badge()
                    ->searchable(),
                TextColumn::make('version')
                    ->label('نسخه')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('is_active')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'فعال' : 'غیرفعال')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            ])
            ->recordActions([
                Action::make('activate')
                    ->label('فعال‌سازی')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (Theme $record): bool => ! $record->is_active)
                    ->action(function (Theme $record): void {
                        try {
                            app(ThemeManager::class)->activate($record->slug);
                            Notification::make()->title("قالب «{$record->name}» فعال شد.")->success()->send();
                        } catch (RuntimeException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageThemes::route('/'),
        ];
    }
}
