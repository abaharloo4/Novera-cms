<?php

declare(strict_types=1);

namespace App\Filament\Resources\CloudOrders;

use App\Cloud\Models\CloudOrder;
use App\Filament\Resources\CloudOrders\Pages\ManageCloudOrders;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CloudOrderResource extends Resource
{
    protected static ?string $model = CloudOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $navigationLabel = 'سفارش‌ها و خریدها';

    protected static ?string $modelLabel = 'سفارش';

    protected static ?string $pluralModelLabel = 'سفارش‌ها';

    protected static string|UnitEnum|null $navigationGroup = 'مدیریت کلود';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('order_number')->label('شماره سفارش')->badge()->searchable(),
                TextColumn::make('customer_name')->label('نام خریدار')->searchable(),
                TextColumn::make('customer_email')->label('ایمیل')->searchable(),
                TextColumn::make('plan_slug')->label('پلن')->badge()->color('gray'),
                TextColumn::make('amount_toman')
                    ->label('مبلغ (تومان)')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'paid' => 'پرداخت‌شده',
                        'pending' => 'در انتظار پرداخت',
                        'failed' => 'ناموفق',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'pending' => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('license.license_key_prefix')->label('پیشوند لایسنس')->badge(),
                TextColumn::make('paid_at')->label('زمان پرداخت')->dateTime()->sortable(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCloudOrders::route('/'),
        ];
    }
}
