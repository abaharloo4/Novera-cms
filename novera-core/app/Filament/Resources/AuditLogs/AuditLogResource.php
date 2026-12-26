<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuditLogs;

use App\Core\Models\AuditLog;
use App\Filament\Resources\AuditLogs\Pages\ManageAuditLogs;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'گزارش رویدادها';

    protected static ?string $modelLabel = 'رویداد';

    protected static ?string $pluralModelLabel = 'گزارش رویدادها';

    protected static string|UnitEnum|null $navigationGroup = 'سیستم';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('action')
                    ->label('عملیات')
                    ->badge()
                    ->searchable(),
                TextColumn::make('entity_type')
                    ->label('موجودیت')
                    ->searchable(),
                TextColumn::make('entity_id')
                    ->label('شناسه')
                    ->searchable(),
                TextColumn::make('actor_type')
                    ->label('نوع عامل')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('ip_address')
                    ->label('IP'),
                TextColumn::make('created_at')
                    ->label('زمان')
                    ->dateTime()
                    ->sortable(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAuditLogs::route('/'),
        ];
    }
}
