@extends('portal.layout')

@section('title', 'ورود به پرتال مشتریان — نوورا کلود')

@section('content')
    <div class="max-w-md mx-auto bg-[var(--nv-surface)] rounded-xl border border-[var(--nv-border)] p-6 sm:p-7 space-y-5">
        <div class="space-y-1">
            <div class="font-mono text-[11px] text-[var(--nv-violet)]">PORTAL ACCESS</div>
            <h1 class="text-xl font-bold">ورود به پرتال لایسنس‌ها</h1>
            <p class="text-sm text-[var(--nv-muted)]">برای مدیریت دامنه‌ها و دانلود آخرین نسخه‌ها وارد شوید.</p>
        </div>

        <form method="post" action="{{ route('portal.login') }}" class="space-y-4">
            @csrf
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

            <x-password-input
                name="password"
                id="login-password"
                label="رمز عبور"
                autocomplete="current-password"
                :required="true"
            />

            <div class="flex items-center justify-between text-xs pt-1">
                <a href="{{ route('portal.password.request') }}" class="inline-flex items-center min-h-[44px] text-[var(--nv-violet)] hover:underline">
                    رمز عبور را فراموش کرده‌اید؟
                </a>
                <a href="{{ route('portal.register.show') }}" class="inline-flex items-center min-h-[44px] text-[var(--nv-muted)] hover:text-[var(--nv-violet)] hover:underline">
                    ثبت‌نام حساب جدید
                </a>
            </div>

            <button type="submit" class="w-full min-h-[44px] rounded-lg bg-[var(--nv-violet)] text-white py-2.5 text-sm font-semibold hover:bg-[var(--nv-violet-hover)] transition-colors">
                ورود به پرتال
            </button>
        </form>
    </div>
@endsection
