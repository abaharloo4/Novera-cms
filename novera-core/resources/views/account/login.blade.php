@extends('account.layout')

@section('title', 'ورود به حساب کاربری — نوورا CMS')

@section('content')
    <div class="max-w-md mx-auto bg-[var(--nv-surface)] rounded-xl border border-[var(--nv-border)] p-6 sm:p-7 space-y-5">
        <div class="space-y-1">
            <div class="font-mono text-[11px] text-[var(--nv-violet)]">MEMBER ACCESS</div>
            <h1 class="text-xl font-bold">ورود به حساب کاربری</h1>
            <p class="text-sm text-[var(--nv-muted)]">با ایمیل یا شماره موبایل خود وارد شوید.</p>
        </div>

        <form method="post" action="{{ route('novera.account.login.store') }}" class="space-y-4">
            @csrf
            <div>
                <label for="login" class="block text-sm font-medium mb-1.5">ایمیل یا شماره موبایل</label>
                <input
                    id="login"
                    type="text"
                    name="login"
                    value="{{ old('login') }}"
                    autocomplete="username"
                    required
                    dir="ltr"
                    placeholder="example@domain.ir یا 09123456789"
                    class="w-full min-h-[44px] text-start rounded-lg border border-[var(--nv-border)] bg-[var(--nv-bg)] px-3.5 py-2 text-sm"
                >
                @error('login')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <x-password-input
                name="password"
                id="member-login-password"
                label="رمز عبور"
                autocomplete="current-password"
                :required="true"
            />

            <label class="flex items-center gap-2.5 min-h-[44px] text-xs text-[var(--nv-muted)] cursor-pointer">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-[var(--nv-border)] text-[var(--nv-violet)]">
                <span>مرا به خاطر بسپار</span>
            </label>

            <button type="submit" class="w-full min-h-[44px] rounded-lg bg-[var(--nv-violet)] text-white py-2.5 text-sm font-semibold hover:bg-[var(--nv-violet-hover)] transition-colors">
                ورود
            </button>
        </form>

        <p class="text-center text-xs text-[var(--nv-muted)] pt-2 border-t border-[var(--nv-border)]">
            حساب کاربری ندارید؟
            <a href="{{ route('novera.account.register') }}" class="text-[var(--nv-violet)] font-medium hover:underline">ثبت‌نام سریع</a>
        </p>
    </div>
@endsection
