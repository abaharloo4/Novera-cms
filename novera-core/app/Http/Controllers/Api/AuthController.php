<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Api\Domain\ProblemDetails;
use App\Core\Actions\RbacManager;
use App\Http\Controllers\Controller;
use App\Localization\Domain\Totp;
use App\Models\User;
use App\Ops\Actions\EmergencyMode;
use App\Ops\Actions\SudoManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

final class AuthController extends Controller
{
    public function login(Request $request): Response
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
            'totp_code' => ['nullable', 'string', 'size:6'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($request->ip());

            return ProblemDetails::response(
                code: 'auth.invalid_credentials',
                title: 'Invalid credentials',
                status: 401,
                detail: 'The provided email or password is incorrect.',
            );
        }

        // TOTP verification if enabled
        if ($user->totp_enabled && $user->totp_secret) {
            if (empty($validated['totp_code']) || ! Totp::verify($user->totp_secret, (string) $validated['totp_code'])) {
                return ProblemDetails::response(
                    code: 'auth.invalid_totp',
                    title: 'Invalid TOTP code',
                    status: 401,
                    detail: 'A valid 6-digit TOTP code is required.',
                );
            }
        }

        RateLimiter::clear($request->ip());

        $abilities = $this->resolveAbilities($user);
        if ($abilities === []) {
            return ProblemDetails::response(
                code: 'auth.no_permissions',
                title: 'Forbidden',
                status: 403,
                detail: 'User has no assigned role or permissions.',
            );
        }

        $token = $user->createToken(
            $validated['device_name'] ?? 'api-token',
            $abilities,
        )->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'totp_enabled' => $user->totp_enabled,
            ],
        ]);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'خروج با موفقیت انجام شد.']);
    }

    public function refresh(Request $request): Response
    {
        $user = $request->user();
        $user->currentAccessToken()->delete();

        $abilities = $this->resolveAbilities($user);
        $token = $user->createToken('api-token', $abilities)->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * @return list<string>
     */
    private function resolveAbilities(User $user): array
    {
        if ($user->hasRole(RbacManager::SUPER_ADMIN_SLUG)) {
            return ['*'];
        }

        /** @var list<string> $perms */
        $perms = $user->roles()
            ->with('permissions')
            ->get()
            ->flatMap(static fn ($role) => $role->permissions->pluck('name'))
            ->unique()
            ->values()
            ->all();

        return $perms;
    }

    public function me(Request $request): Response
    {
        $user = $request->user()->load('roles.permissions');

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->roles->pluck('slug'),
            'permissions' => $user->roles->flatMap->permissions->pluck('name')->unique(),
            'totp_enabled' => $user->totp_enabled,
        ]);
    }

    /**
     * Enable TOTP — generate secret and return provisioning URI.
     * The secret is stored but NOT activated until verify is called.
     */
    public function totpEnable(Request $request): Response
    {
        $user = $request->user();

        if ($user->totp_enabled) {
            return ProblemDetails::response(
                code: 'auth.totp_already_enabled',
                title: 'TOTP already enabled',
                status: 409,
                detail: 'TOTP is already enabled for this account.',
            );
        }

        $secret = Totp::generateSecret();

        // Store as pending (not yet enabled)
        $user->totp_secret = $secret;
        $user->save();

        return response()->json([
            'secret' => $secret,
            'provisioning_uri' => Totp::provisioningUri($secret, $user->email),
            'message' => 'Scan the QR code with your authenticator app, then verify with a code.',
        ]);
    }

    /**
     * Verify TOTP code and activate 2FA.
     */
    public function totpVerify(Request $request): Response
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $request->user();
        $rateKey = "totp:{$user->id}";

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return ProblemDetails::response(
                code: 'auth.totp_rate_limited',
                title: 'Too many attempts',
                status: 429,
                detail: 'Too many invalid TOTP attempts. Please try again later.',
            );
        }

        if (! $user->totp_secret) {
            return ProblemDetails::response(
                code: 'auth.totp_not_setup',
                title: 'TOTP not set up',
                status: 400,
                detail: 'Please call /auth/totp/enable first.',
            );
        }

        if (! Totp::verify($user->totp_secret, $validated['code'])) {
            RateLimiter::hit($rateKey, 60);

            return ProblemDetails::response(
                code: 'auth.invalid_totp',
                title: 'Invalid TOTP code',
                status: 401,
                detail: 'The provided code is invalid.',
            );
        }

        RateLimiter::clear($rateKey);
        $user->update(['totp_enabled' => true]);

        return response()->json([
            'message' => 'TOTP enabled successfully.',
            'totp_enabled' => true,
        ]);
    }

    /**
     * Disable TOTP 2FA.
     */
    public function totpDisable(Request $request): Response
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $request->user();

        if (! $user->totp_enabled) {
            return ProblemDetails::response(
                code: 'auth.totp_not_enabled',
                title: 'TOTP not enabled',
                status: 400,
                detail: 'TOTP is not enabled for this account.',
            );
        }

        $totpRateKey = "totp:{$user->id}";
        if (RateLimiter::tooManyAttempts($totpRateKey, 5)) {
            return ProblemDetails::response(
                code: 'auth.totp_rate_limited',
                title: 'Too many TOTP attempts',
                status: 429,
                detail: 'Too many invalid TOTP attempts. Try again later.',
            );
        }

        if (! Totp::verify($user->totp_secret, $validated['code'])) {
            RateLimiter::hit($totpRateKey, 300);

            return ProblemDetails::response(
                code: 'auth.invalid_totp',
                title: 'Invalid TOTP code',
                status: 401,
                detail: 'The provided code is invalid.',
            );
        }

        RateLimiter::clear($totpRateKey);

        $user->totp_enabled = false;
        $user->totp_secret = null;
        $user->save();

        return response()->json([
            'message' => 'TOTP disabled.',
            'totp_enabled' => false,
        ]);
    }

    // Emergency Mode (requires sudo + settings.write ability)

    public function emergencyStatus(Request $request): Response
    {
        $enabled = (bool) config('emergency_mode', false);

        return response()->json([
            'emergency_mode' => $enabled,
        ]);
    }

    public function emergencyActivate(Request $request, SudoManager $sudo): Response
    {
        $userId = (string) $request->user()->id;
        $sudo->require($userId);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        app(EmergencyMode::class)->activate(
            actorId: $userId,
            reason: $validated['reason'] ?? 'Manual emergency trigger via API',
        );

        return response()->json([
            'message' => 'Emergency mode activated. All sessions and tokens revoked.',
        ]);
    }

    public function emergencyDeactivate(Request $request, SudoManager $sudo): Response
    {
        $userId = (string) $request->user()->id;
        $sudo->require($userId);

        app(EmergencyMode::class)->deactivate(
            actorId: $userId,
        );

        return response()->json([
            'message' => 'Emergency mode deactivated.',
        ]);
    }
}
