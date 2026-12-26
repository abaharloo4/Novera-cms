@extends('account.layout')

@section('title', 'ثبت‌نام حساب کاربری — نوورا CMS')

@section('content')
    <div class="max-w-md mx-auto bg-[var(--nv-surface)] rounded-xl border border-[var(--nv-border)] p-6 sm:p-7 space-y-5">
        <div class="space-y-1">
            <div class="font-mono text-[11px] text-[var(--nv-violet)]">CREATE ACCOUNT</div>
            <h1 class="text-xl font-bold">ایجاد حساب کاربری</h1>
            <p class="text-sm text-[var(--nv-muted)]">مشخصات خود را وارد کنید تا حساب شما در سایت ساخته شود.</p>
        </div>

        <form method="post" action="{{ route('novera.account.register.store') }}" class="space-y-4">
            @csrf
            <div>
                <label for="name" class="block text-sm font-medium mb-1.5">نام و نام خانوادگی</label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    autocomplete="name"
                    required
                    class="w-full min-h-[44px] rounded-lg border border-[var(--nv-border)] bg-[var(--nv-bg)] px-3.5 py-2 text-sm"
                >
                @error('name')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-medium mb-1.5">ایمیل</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    autocomplete="email"
                    required
                    dir="ltr"
                    class="w-full min-h-[44px] text-start rounded-lg border border-[var(--nv-border)] bg-[var(--nv-bg)] px-3.5 py-2 text-sm"
                >
                @error('email')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="mobile" class="block text-sm font-medium mb-1.5">شماره موبایل (اختیاری)</label>
                <input
                    id="mobile"
                    type="tel"
                    name="mobile"
                    value="{{ old('mobile') }}"
                    autocomplete="tel"
                    placeholder="09123456789"
                    dir="ltr"
                    class="w-full min-h-[44px] text-start rounded-lg border border-[var(--nv-border)] bg-[var(--nv-bg)] px-3.5 py-2 text-sm font-mono"
                >
                @error('mobile')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <x-password-input
                name="password"
                id="member-register-password"
                label="رمز عبور (حداقل ۸ کاراکتر)"
                autocomplete="new-password"
                :required="true"
                minlength="8"
            />

            <x-password-input
                name="password_confirmation"
                id="member-register-password-confirmation"
                label="تکرار رمز عبور"
                autocomplete="new-password"
                :required="true"
                minlength="8"
            />

            <button type="submit" class="w-full min-h-[44px] rounded-lg bg-[var(--nv-violet)] text-white py-2.5 text-sm font-semibold hover:bg-[var(--nv-violet-hover)] transition-colors">
                ثبت‌نام
            </button>
        </form>

        <p class="text-center text-xs text-[var(--nv-muted)] pt-2 border-t border-[var(--nv-border)]">
            قبلاً ثبت‌نام کرده‌اید؟
            <a href="{{ route('novera.account.login') }}" class="text-[var(--nv-violet)] font-medium hover:underline">ورود به حساب</a>
        </p>
    </div>
@endsection
