<?php

declare(strict_types=1);

namespace App\Ops\Actions;

use App\Core\Actions\RbacManager;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

final class CreateSuperAdmin
{
    public function __construct(
        private readonly RbacManager $rbac,
    ) {}

    public function handle(string $email, string $password, string $name = 'مدیر سایت'): User
    {
        $user = User::query()->create([
            'name' => $name,
            'email' => strtolower(trim($email)),
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ]);

        $role = $this->rbac->ensureRole(RbacManager::SUPER_ADMIN_SLUG, 'مدیر کل', isSystem: true);
        $this->rbac->assignRole($user, $role);

        return $user;
    }
}
