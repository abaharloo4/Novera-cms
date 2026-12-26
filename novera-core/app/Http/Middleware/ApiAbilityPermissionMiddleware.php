<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to verify that a Sanctum token's abilities intersect with
 * the authenticated user's actual RBAC permissions.
 *
 * A token may declare abilities (e.g. "entries.read"), but the user must
 * actually possess the corresponding RBAC permission(s) through their roles.
 * If there is no intersection, the request is rejected with 403.
 *
 * Usage:
 *   Route::middleware('api.ability:entries.read,entries.write')
 *   Route::middleware('api.permission:content.entries.read')
 */
final class ApiAbilityPermissionMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     * @param  string  $requiredAbilities  Comma-separated required token abilities
     * @param  string  $requiredPermissions  Comma-separated required user permissions
     */
    public function handle(Request $request, Closure $next, string $requiredAbilities = '', string $requiredPermissions = ''): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // Check token abilities (uses Sanctum tokenCan so ['*'] wildcard works)
        if ($requiredAbilities !== '') {
            $requiredAbilityList = array_map('trim', explode(',', $requiredAbilities));
            $hasAbility = false;

            foreach ($requiredAbilityList as $ability) {
                if ($user->tokenCan($ability)) {
                    $hasAbility = true;
                    break;
                }
            }

            if (! $hasAbility) {
                return response()->json([
                    'message' => 'Token does not have required ability.',
                    'required' => $requiredAbilityList,
                ], 403);
            }

            if ($requiredPermissions === '') {
                $hasRbac = false;
                foreach ($requiredAbilityList as $ability) {
                    if ($user->hasPermission($ability)) {
                        $hasRbac = true;
                        break;
                    }
                }
                if (! $hasRbac) {
                    return response()->json([
                        'message' => 'User does not have required RBAC permission.',
                        'required' => $requiredAbilityList,
                    ], 403);
                }
            }
        }

        // Check user RBAC permissions (if permissions are required)
        if ($requiredPermissions !== '') {
            $requiredPermissionList = array_map('trim', explode(',', $requiredPermissions));
            $userPermissions = $this->getUserPermissions($user);

            $hasPermission = count(array_intersect($requiredPermissionList, $userPermissions)) > 0;

            if (! $hasPermission) {
                return response()->json([
                    'message' => 'User does not have required permission.',
                    'required' => $requiredPermissionList,
                    'user_permissions' => $userPermissions,
                ], 403);
            }
        }

        return $next($request);
    }

    /**
     * Get all permission strings for a user via their roles.
     *
     * @return list<string>
     */
    private function getUserPermissions(User $user): array
    {
        $permissions = [];

        foreach ($user->roles as $role) {
            foreach ($role->permissions as $permission) {
                $permissions[] = $permission->name;
            }
        }

        return array_unique($permissions);
    }
}
