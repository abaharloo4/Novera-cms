<?php

declare(strict_types=1);

namespace App\Core\Http\Controllers\Web;

use App\Core\Models\Member;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

final class MemberAuthController extends Controller
{
    public function showRegister(): View
    {
        return view('account.register');
    }

    public function register(Request $request): RedirectResponse
    {
        /** @var array{name: string, email: string, mobile?: ?string, password: string} $validated */
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'mobile' => ['nullable', 'string', 'regex:/^09\d{9}$/'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'name.required' => 'نام و نام خانوادگی الزامی است.',
            'email.required' => 'ایمیل الزامی است.',
            'email.email' => 'فرمت ایمیل معتبر نیست.',
            'mobile.regex' => 'شماره موبایل باید ۱۱ رقم و با ۰۹ شروع شود.',
            'password.required' => 'رمز عبور الزامی است.',
            'password.min' => 'رمز عبور باید حداقل ۸ کاراکتر باشد.',
            'password.confirmed' => 'تکرار رمز عبور با رمز عبور یکسان نیست.',
        ]);

        $email = strtolower(trim($validated['email']));
        $mobile = isset($validated['mobile']) && trim($validated['mobile']) !== ''
            ? trim($validated['mobile'])
            : null;

        if (Member::query()->where('email', $email)->exists()) {
            return back()
                ->withErrors(['email' => 'این ایمیل قبلاً ثبت شده است. لطفاً وارد شوید.'])
                ->withInput($request->only('name', 'email', 'mobile'));
        }

        if ($mobile !== null && Member::query()->where('mobile', $mobile)->exists()) {
            return back()
                ->withErrors(['mobile' => 'این شماره موبایل قبلاً ثبت شده است.'])
                ->withInput($request->only('name', 'email', 'mobile'));
        }

        $member = Member::query()->create([
            'name' => trim($validated['name']),
            'email' => $email,
            'mobile' => $mobile,
            'password' => $validated['password'],
            'status' => 'active',
            'locale' => 'fa',
        ]);

        Auth::guard('member')->login($member, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('novera.account.index'))
            ->with('status', 'ثبت‌نام شما با موفقیت انجام شد.');
    }

    public function showLogin(): View
    {
        return view('account.login');
    }

    public function login(Request $request): RedirectResponse
    {
        /** @var array{login: string, password: string} $validated */
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'ایمیل یا شماره موبایل الزامی است.',
            'password.required' => 'رمز عبور الزامی است.',
        ]);

        $identifier = strtolower(trim($validated['login']));

        $member = Member::query()
            ->where(function ($query) use ($identifier): void {
                $query->where('email', $identifier)
                    ->orWhere('mobile', $identifier);
            })
            ->first();

        if ($member === null || ! Hash::check($validated['password'], (string) $member->password)) {
            return back()
                ->withErrors(['login' => 'اطلاعات ورود نادرست است.'])
                ->withInput($request->only('login'));
        }

        if ($member->status !== 'active') {
            return back()
                ->withErrors(['login' => 'حساب کاربری شما غیرفعال است.'])
                ->withInput($request->only('login'));
        }

        Auth::guard('member')->login($member, remember: $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('novera.account.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('member')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('novera.home');
    }

    public function verifyCredentialsForCloud(Request $request): JsonResponse
    {
        $secret = (string) config('services.novera_cloud.internal_secret', '');
        $signature = (string) $request->header('X-Novera-Signature', '');
        $expected = $secret !== '' ? hash_hmac('sha256', $request->getContent(), $secret) : '';

        if ($secret === '' || $signature === '' || ! hash_equals($expected, $signature)) {
            return response()->json(['valid' => false, 'message' => 'Unauthorized'], 403);
        }

        /** @var array{email: string, password: string} $validated */
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($validated['email']));

        $member = Member::query()
            ->where('email', $email)
            ->where('status', 'active')
            ->first();

        if ($member !== null && Hash::check($validated['password'], (string) $member->password)) {
            return response()->json([
                'valid' => true,
                'name' => $member->name,
                'email' => $member->email,
            ]);
        }

        $user = User::query()->where('email', $email)->first();
        if ($user !== null && Hash::check($validated['password'], (string) $user->password)) {
            return response()->json([
                'valid' => true,
                'name' => $user->name,
                'email' => $user->email,
            ]);
        }

        return response()->json(['valid' => false], 401);
    }
}
