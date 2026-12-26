<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Core\Actions\RbacManager;
use App\Filament\Concerns\ChecksRbacPermission;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use UnitEnum;

class UserResource extends Resource
{
    use ChecksRbacPermission;

    protected static function requiredPermissionPrefix(): string
    {
        return 'users';
    }

    public static function canEdit(Model $record): bool
    {
        $actor = auth()->user();
        if (! $actor instanceof User) {
            return false;
        }

        if ($record instanceof User && $record->hasRole(RbacManager::SUPER_ADMIN_SLUG) && ! $actor->hasRole(RbacManager::SUPER_ADMIN_SLUG)) {
            return false;
        }

        return static::userHas('edit');
    }

    public static function canDelete(Model $record): bool
    {
        $actor = auth()->user();
        if (! $actor instanceof User) {
            return false;
        }

        if ($record instanceof User && $record->hasRole(RbacManager::SUPER_ADMIN_SLUG)) {
            if (! $actor->hasRole(RbacManager::SUPER_ADMIN_SLUG)) {
                return false;
            }

            $superAdminCount = User::query()
                ->whereHas('roles', static fn ($q) => $q->where('slug', RbacManager::SUPER_ADMIN_SLUG))
                ->count();

            if ($superAdminCount <= 1) {
                return false;
            }
        }

        return static::userHas('delete');
    }

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $navigationLabel = 'کاربران و مدیران';

    protected static ?string $modelLabel = 'کاربر';

    protected static ?string $pluralModelLabel = 'کاربران';

    protected static string|UnitEnum|null $navigationGroup = 'سیستم';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('نام و نام خانوادگی')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('ایمیل')
                    ->required()
                    ->email()
                    ->maxLength(255)
                    ->unique(User::class, ignoreRecord: true),
                TextInput::make('password')
                    ->label('رمز عبور')
                    ->password()
                    ->revealable()
                    ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('نام')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('ایمیل')
                    ->searchable(),
                TextColumn::make('email_verified_at')
                    ->label('تایید ایمیل')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
