<?php

declare(strict_types=1);

namespace App\Cloud\Http;

use App\Cloud\Models\CloudActivation;
use App\Cloud\Models\CloudLicense;
use App\Cloud\Models\CloudProduct;
use App\Cloud\Models\CloudRelease;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PortalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        if ($user === null) {
            return view('portal.login');
        }

        $licenses = CloudLicense::query()
            ->with('activations')
            ->where('customer_email', $user->email)
            ->orderByDesc('id')
            ->get();

        $entitledSlugs = $licenses
            ->where('status', 'active')
            ->flatMap(static fn (CloudLicense $l): array => $l->entitlements_json)
            ->unique()
            ->values()
            ->all();

        $products = CloudProduct::query()
            ->with('releases')
            ->whereIn('slug', $entitledSlugs)
            ->get();

        return view('portal.dashboard', [
            'user' => $user,
            'licenses' => $licenses,
            'products' => $products,
        ]);
    }

    public function showRegister(): View
    {
        return view('portal.register');
    }

    public function register(Request $request): RedirectResponse
    {
        /** @var array{name: string, email: string, password: string} $validated */
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'name.required' => 'نام و نام خانوادگی الزامی است.',
            'email.required' => 'ایمیل الزامی است.',
            'email.email' => 'فرمت ایمیل معتبر نیست.',
            'password.required' => 'رمز عبور الزامی است.',
            'password.min' => 'رمز عبور باید حداقل ۸ کاراکتر باشد.',
            'password.confirmed' => 'تکرار رمز عبور با رمز عبور یکسان نیست.',
        ]);

        $email = strtolower(trim($validated['email']));
        if (User::query()->where('email', $email)->exists()) {
            return back()
                ->withErrors(['email' => 'این ایمیل قبلاً ثبت شده است. لطفاً وارد شوید یا رمز عبور را بازیابی کنید.'])
                ->withInput($request->only('name', 'email'));
        }

        $user = User::query()->create([
            'name' => trim($validated['name']),
            'email' => $email,
            'password' => $validated['password'],
            'is_admin' => false,
        ]);

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('portal.index'))
            ->with('status', 'حساب کاربری شما با موفقیت ساخته شد.');
    }

    public function login(Request $request): RedirectResponse
    {
        /** @var array{email: string, password: string} $credentials */
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'ایمیل الزامی است.',
            'email.email' => 'فرمت ایمیل معتبر نیست.',
            'password.required' => 'رمز عبور الزامی است.',
        ]);

        $credentials['email'] = strtolower(trim($credentials['email']));

        if (! Auth::attempt($credentials, remember: true)) {
            $coreUser = $this->verifyWithCore($credentials['email'], $credentials['password']);
            if ($coreUser === null) {
                return back()->withErrors(['email' => 'ایمیل یا رمز عبور نادرست است.'])->withInput($request->only('email'));
            }

            $user = User::query()->updateOrCreate(
                ['email' => $coreUser['email']],
                [
                    'name' => $coreUser['name'],
                    'password' => $credentials['password'],
                    'is_admin' => false,
                ]
            );
            Auth::login($user, remember: true);
        }

        $request->session()->regenerate();

        $redirectTo = $request->input('redirect_to');
        if (is_string($redirectTo) && str_starts_with($redirectTo, '/') && ! str_starts_with($redirectTo, '//')) {
            return redirect()->to($redirectTo);
        }

        return redirect()->intended(route('portal.index'));
    }

    public function showForgotPassword(): View
    {
        return view('portal.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'ایمیل الزامی است.',
            'email.email' => 'فرمت ایمیل معتبر نیست.',
        ]);

        Password::sendResetLink(['email' => strtolower(trim((string) $validated['email']))]);

        return back()->with('status', 'اگر حسابی با این ایمیل ثبت شده باشد، لینک بازیابی رمز عبور ارسال شد.');
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('portal.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'email.required' => 'ایمیل الزامی است.',
            'email.email' => 'فرمت ایمیل معتبر نیست.',
            'password.required' => 'رمز عبور جدید الزامی است.',
            'password.min' => 'رمز عبور باید حداقل ۸ کاراکتر باشد.',
            'password.confirmed' => 'تکرار رمز عبور یکسان نیست.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'لینک بازیابی نامعتبر یا منقضی شده است.']);
        }

        return redirect()->route('portal.index')
            ->with('status', 'رمز عبور شما با موفقیت تغییر یافت. اکنون می‌توانید وارد شوید.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.index');
    }

    public function deactivateActivation(Request $request, CloudActivation $activation): RedirectResponse
    {
        $user = $request->user();
        $license = $activation->license;

        if ($user === null || $license === null || $license->customer_email !== $user->email) {
            abort(403);
        }

        $activation->update(['status' => 'deactivated']);

        return back()->with('status', "دامنه {$activation->domain} آزاد شد و اکنون قابل انتقال به سایت دیگر است.");
    }

    public function downloadRelease(Request $request, CloudRelease $release): StreamedResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $product = $release->product;
        if ($product === null) {
            abort(404);
        }

        $hasLicense = CloudLicense::query()
            ->where('customer_email', $user->email)
            ->where('status', 'active')
            ->get()
            ->contains(static fn (CloudLicense $l): bool => ($l->expires_at === null || ! $l->expires_at->isPast())
                && in_array($product->slug, $l->entitlements_json, true));

        if (! $hasLicense) {
            abort(403, 'لایسنس فعالی برای این محصول ندارید.');
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($release->artifact_path)) {
            abort(404, 'فایل بسته یافت نشد.');
        }

        return $disk->download($release->artifact_path, "{$product->slug}-{$release->version}.zip");
    }

    /**
     * @return array{name: string, email: string}|null
     */
    private function verifyWithCore(string $email, string $password): ?array
    {
        $coreUrl = rtrim((string) config('services.novera_core.url', ''), '/');
        $secret = (string) config('services.novera_core.internal_secret', '');

        if ($coreUrl === '' || $secret === '') {
            return null;
        }

        $body = json_encode(['email' => $email, 'password' => $password], JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            return null;
        }

        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'X-Novera-Signature' => hash_hmac('sha256', $body, $secret),
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ])
                ->withBody($body, 'application/json')
                ->post("{$coreUrl}/api/v1/internal/verify-member");

            if (! $response->successful()) {
                return null;
            }

            /** @var array{valid?: bool, name?: string, email?: string} $data */
            $data = $response->json();
            if (($data['valid'] ?? false) !== true || ! is_string($data['email'] ?? null)) {
                return null;
            }

            return [
                'name' => (string) ($data['name'] ?? $email),
                'email' => strtolower(trim((string) $data['email'])),
            ];
        } catch (\Throwable) {
            return null;
        }
    }
}
