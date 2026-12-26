<?php

declare(strict_types=1);

namespace App\Filament\Resources\Settings;

use App\Core\Models\Setting;
use App\Filament\Concerns\ChecksRbacPermission;
use App\Filament\Resources\Settings\Pages\ManageSettings;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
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

class SettingResource extends Resource
{
    use ChecksRbacPermission;

    protected static function requiredPermissionPrefix(): string
    {
        return 'settings';
    }

    protected static ?string $model = Setting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'تنظیمات';

    protected static ?string $modelLabel = 'تنظیم';

    protected static ?string $pluralModelLabel = 'تنظیمات';

    protected static string|UnitEnum|null $navigationGroup = 'سیستم';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('scope')
                    ->label('حوزه (Scope)')
                    ->default('global')
                    ->required(),
                TextInput::make('scope_id')
                    ->label('شناسه حوزه')
                    ->default('default')
                    ->required(),
                TextInput::make('key')
                    ->label('کلید')
                    ->required(),
                Select::make('type')
                    ->label('نوع داده')
                    ->options([
                        'string' => 'متن',
                        'int' => 'عدد',
                        'bool' => 'بله/خیر',
                        'json' => 'JSON',
                        'secret' => 'رمز (رمزنگاری‌شده)',
                    ])
                    ->default('string')
                    ->required(),
                Textarea::make('value')
                    ->label('مقدار')
                    ->columnSpanFull(),
                Toggle::make('is_encrypted')
                    ->label('رمزنگاری‌شده'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('scope')
                    ->label('حوزه')
                    ->badge(),
                TextColumn::make('key')
                    ->label('کلید')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('نوع')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('value')
                    ->label('مقدار')
                    ->formatStateUsing(fn (Setting $record): string => $record->is_encrypted ? '••••••••' : (string) ($record->value ?? ''))
                    ->limit(50),
                IconColumn::make('is_encrypted')
                    ->label('رمزنگاری')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSettings::route('/'),
        ];
    }
}
