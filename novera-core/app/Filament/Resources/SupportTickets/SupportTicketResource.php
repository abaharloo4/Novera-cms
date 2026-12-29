<?php

declare(strict_types=1);

namespace App\Filament\Resources\SupportTickets;

use App\Filament\Concerns\ChecksRbacPermission;
use App\Filament\Resources\SupportTickets\Pages\ManageSupportTickets;
use App\Support\Models\SupportTicket;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class SupportTicketResource extends Resource
{
    use ChecksRbacPermission;

    protected static function requiredPermissionPrefix(): string
    {
        return 'support';
    }

    protected static ?string $model = SupportTicket::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLifebuoy;

    protected static ?string $navigationLabel = 'تیکت‌های پشتیبانی';

    protected static ?string $modelLabel = 'تیکت';

    protected static ?string $pluralModelLabel = 'تیکت‌ها';

    protected static string|UnitEnum|null $navigationGroup = 'عملیات';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('ticket_number')
                    ->label('شماره تیکت')
                    ->required()
                    ->maxLength(64)
                    ->unique(ignoreRecord: true),
                TextInput::make('subject')
                    ->label('موضوع')
                    ->required()
                    ->maxLength(255),
                Select::make('category')
                    ->label('دسته')
                    ->options([
                        'general' => 'عمومی',
                        'orders' => 'سفارش‌ها',
                        'payments' => 'پرداخت‌ها',
                        'technical' => 'فنی',
                    ])
                    ->default('general')
                    ->required(),
                Select::make('priority')
                    ->label('اولویت')
                    ->options([
                        'low' => 'کم',
                        'normal' => 'عادی',
                        'high' => 'بالا',
                        'urgent' => 'فوری',
                    ])
                    ->default('normal')
                    ->required(),
                Select::make('status')
                    ->label('وضعیت')
                    ->options([
                        'open' => 'باز',
                        'waiting_customer' => 'در انتظار مشتری',
                        'in_progress' => 'در حال بررسی',
                        'resolved' => 'حل‌شده',
                        'closed' => 'بسته',
                    ])
                    ->default('open')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ticket_number')->label('شماره')->searchable()->sortable(),
                TextColumn::make('subject')->label('موضوع')->searchable(),
                TextColumn::make('priority')->label('اولویت')->badge(),
                TextColumn::make('status')->label('وضعیت')->badge(),
                TextColumn::make('messages_count')->label('پیام‌ها')->counts('messages'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('وضعیت')
                    ->options([
                        'open' => 'باز',
                        'waiting_customer' => 'در انتظار مشتری',
                        'in_progress' => 'در حال بررسی',
                        'resolved' => 'حل‌شده',
                        'closed' => 'بسته',
                    ]),
                SelectFilter::make('priority')
                    ->label('اولویت')
                    ->options([
                        'low' => 'کم',
                        'normal' => 'عادی',
                        'high' => 'بالا',
                        'urgent' => 'فوری',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSupportTickets::route('/'),
        ];
    }
}
