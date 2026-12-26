<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Core\Actions\RbacManager;
use App\Core\Models\Role;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'totp_enabled'])]
#[Hidden(['password', 'remember_token', 'totp_secret'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasRole(RbacManager::SUPER_ADMIN_SLUG) || $this->roles()->exists();
    }

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }

    /** @var list<string>|null */
    private ?array $cachedRoleSlugs = null;

    /** @var array<string, bool> */
    private array $cachedPermissions = [];

    public function hasRole(string $slug): bool
    {
        if ($this->cachedRoleSlugs === null) {
            if ($this->relationLoaded('roles')) {
                $this->cachedRoleSlugs = $this->roles->pluck('slug')->values()->all();
            } else {
                $this->cachedRoleSlugs = $this->roles()->pluck('slug')->values()->all();
            }
        }

        return in_array($slug, $this->cachedRoleSlugs, true);
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->hasRole(RbacManager::SUPER_ADMIN_SLUG)) {
            return true;
        }

        if (array_key_exists($permission, $this->cachedPermissions)) {
            return $this->cachedPermissions[$permission];
        }

        $allowed = $this->roles()
            ->whereHas('permissions', static fn ($query) => $query->where('name', $permission))
            ->exists();

        return $this->cachedPermissions[$permission] = $allowed;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'totp_secret' => 'encrypted',
            'totp_enabled' => 'boolean',
        ];
    }
}
