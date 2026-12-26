<?php

declare(strict_types=1);

namespace App\Core\Http\Controllers\Web;

use App\Core\Models\Member;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

final class MemberAccountController extends Controller
{
    public function index(Request $request): View
    {
        /** @var Member $member */
        $member = $request->user('member');

        return view('account.dashboard', [
            'member' => $member,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var Member $member */
        $member = $request->user('member');

        /** @var array{name: string, email: string, mobile?: ?string} $validated */
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'mobile' => ['nullable', 'string', 'regex:/^09\d{9}$/'],
        ], [
            'name.required' => 'نام و نام خانوادگی الزامی است.',
            'email.required' => 'ایمیل الزامی است.',
            'email.email' => 'فرمت ایمیل معتبر نیست.',
            'mobile.regex' => 'شماره موبایل باید ۱۱ رقم و با ۰۹ شروع شود.',
        ]);

        $email = strtolower(trim($validated['email']));
        $mobile = isset($validated['mobile']) && trim($validated['mobile']) !== ''
            ? trim($validated['mobile'])
            : null;

        if (Member::query()->where('email', $email)->whereKeyNot($member->id)->exists()) {
            return back()->withErrors(['email' => 'این ایمیل برای حساب دیگری ثبت شده است.'])->withInput();
        }

        if ($mobile !== null && Member::query()->where('mobile', $mobile)->whereKeyNot($member->id)->exists()) {
            return back()->withErrors(['mobile' => 'این شماره موبایل برای حساب دیگری ثبت شده است.'])->withInput();
        }

        $member->update([
            'name' => trim($validated['name']),
            'email' => $email,
            'mobile' => $mobile,
        ]);

        return back()->with('status', 'مشخصات حساب کاربری به‌روزرسانی شد.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var Member $member */
        $member = $request->user('member');

        /** @var array{current_password: string, password: string} $validated */
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'current_password.required' => 'رمز عبور فعلی الزامی است.',
            'password.required' => 'رمز عبور جدید الزامی است.',
            'password.min' => 'رمز عبور جدید باید حداقل ۸ کاراکتر باشد.',
            'password.confirmed' => 'تکرار رمز عبور جدید یکسان نیست.',
        ]);

        if (! Hash::check($validated['current_password'], (string) $member->password)) {
            return back()->withErrors(['current_password' => 'رمز عبور فعلی نادرست است.']);
        }

        $member->update([
            'password' => $validated['password'],
        ]);

        return back()->with('status', 'رمز عبور شما با موفقیت تغییر یافت.');
    }
}
