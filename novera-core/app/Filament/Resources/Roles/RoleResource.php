<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles;

use App\Core\Actions\RbacManager;
use App\Core\Models\Role;
use App\Filament\Concerns\ChecksRbacPermission;
use App\Filament\Resources\Roles\Pages\ManageRoles;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class RoleResource extends Resource
{
    use ChecksRbacPermission;

    protected static function requiredPermissionPrefix(): string
    {
        return 'roles';
    }

    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'نقش‌ها و دسترسی‌ها';

    protected static ?string $modelLabel = 'نقش';

    protected static ?string $pluralModelLabel = 'نقش‌ها';

    protected static string|UnitEnum|null $navigationGroup = 'سیستم';

    public static function canDelete(Model $record): bool
    {
        if (! static::userHas('delete')) {
            return false;
        }

        if (! $record instanceof Role) {
            return false;
        }

        if ($record->is_system || $record->slug === RbacManager::SUPER_ADMIN_SLUG) {
            return false;
        }

        return ! $record->users()->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('نام نقش')
                    ->required()
                    ->maxLength(120),
                TextInput::make('slug')
                    ->label('شناسه (slug)')
                    ->required()
                    ->maxLength(80)
                    ->regex('/^[a-z0-9\-_]+$/')
                    ->unique(ignoreRecord: true)
                    ->disabled(fn (?Role $record): bool => $record !== null && ($record->is_system || $record->slug === RbacManager::SUPER_ADMIN_SLUG)),
                CheckboxList::make('permissions')
                    ->label('دسترسی‌ها')
                    ->relationship('permissions', 'name')
                    ->columns(2)
                    ->searchable()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('نام نقش')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('شناسه')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('permissions_count')
                    ->label('تعداد دسترسی')
                    ->counts('permissions')
                    ->sortable(),
                TextColumn::make('users_count')
                    ->label('تعداد کاربر')
                    ->counts('users')
                    ->sortable(),
                IconColumn::make('is_system')
                    ->label('سیستمی')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (Role $record): bool => ! static::canDelete($record)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRoles::route('/'),
        ];
    }
}
