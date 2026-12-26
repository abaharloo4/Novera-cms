@extends('portal.layout')

@section('title', "تکمیل خرید: {$plan['name']}")

@section('content')
    <div class="max-w-3xl mx-auto grid gap-6 md:grid-cols-5">
        <div class="md:col-span-3 rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-6 space-y-5">
            <h1 class="text-xl font-bold">اطلاعات خریدار و پرداخت</h1>

            @guest
                <div x-data="checkoutAuth" class="rounded-lg border border-[var(--nv-border)] bg-[var(--nv-surface-alt)] p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="text-[var(--nv-muted)]">قبلاً در پرتال نوورا کلود ثبت‌نام کرده‌اید؟</span>
                        <button type="button" @click="toggleLogin" x-text="loginLabel" class="min-h-[44px] font-semibold text-[var(--nv-violet)] hover:underline"></button>
                    </div>

                    <form x-show="showLogin" method="post" action="{{ route('portal.login') }}" class="space-y-3 pt-2 border-t border-[var(--nv-border)]">
                        @csrf
                        <input type="hidden" name="redirect_to" value="{{ route('checkout.show', $plan['slug'], false) }}">
                        <div>
                            <label for="checkout-login-email" class="block text-xs font-medium mb-1">ایمیل حساب</label>
                            <input id="checkout-login-email" type="email" name="email" value="{{ old('customer_email', old('email')) }}" required dir="ltr" class="w-full min-h-[44px] text-start rounded-lg border border-[var(--nv-border)] bg-[var(--nv-bg)] px-3 py-2 text-sm">
                        </div>
                        <x-password-input
                            name="password"
                            id="checkout-login-password"
                            label="رمز عبور"
                            autocomplete="current-password"
                            :required="true"
                        />
                        <button type="submit" class="w-full min-h-[44px] rounded-lg bg-[var(--nv-text)] text-[var(--nv-bg)] py-2 text-xs font-semibold hover:opacity-90">
                            ورود و ادامه خرید
                        </button>
                    </form>
                </div>
            @else
                <div class="rounded-lg border border-[var(--nv-violet)]/35 bg-[var(--nv-violet)]/10 px-4 py-3 text-xs flex flex-wrap items-center justify-between gap-2">
                    <span>وارد شده با حساب: <strong dir="ltr">{{ auth()->user()->email }}</strong></span>
                    <span class="text-[var(--nv-violet)] font-medium">لایسنس به همین حساب متصل می‌شود</span>
                </div>
            @endguest

            <form method="post" action="{{ route('checkout.store', $plan['slug']) }}" class="space-y-4">
                @csrf
                <div>
                    <label for="customer_name" class="block text-sm font-medium mb-1.5">نام و نام خانوادگی</label>
                    <input id="customer_name" type="text" name="customer_name" value="{{ old('customer_name', auth()->user()?->name) }}" required class="w-full min-h-[44px] rounded-lg border border-[var(--nv-border)] bg-[var(--nv-bg)] px-3.5 py-2 text-sm">
                    @error('customer_name')<p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="customer_email" class="block text-sm font-medium mb-1.5">ایمیل (برای صدور لایسنس و ورود به پرتال)</label>
                    <input id="customer_email" type="email" name="customer_email" value="{{ old('customer_email', auth()->user()?->email) }}" required dir="ltr" class="w-full min-h-[44px] text-start rounded-lg border border-[var(--nv-border)] bg-[var(--nv-bg)] px-3.5 py-2 text-sm">
                    @error('customer_email')<p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="domain" class="block text-sm font-medium mb-1.5">آدرس دامنه سایت (برای فعال‌سازی لایسنس)</label>
                    <input id="domain" type="text" name="domain" value="{{ old('domain') }}" required dir="ltr" placeholder="example.ir یا 127.0.0.1:8000" class="w-full min-h-[44px] text-start rounded-lg border border-[var(--nv-border)] bg-[var(--nv-bg)] px-3.5 py-2 text-sm font-mono">
                    @error('domain')<p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>@enderror
                </div>

                @guest
                    <x-password-input
                        name="password"
                        id="checkout-password"
                        label="رمز عبور پرتال مشتریان (حداقل ۶ کاراکتر)"
                        autocomplete="new-password"
                        :required="true"
                        minlength="6"
                    />
                @endguest

                <div>
                    <label for="gateway" class="block text-sm font-medium mb-1.5">درگاه پرداخت</label>
                    <select id="gateway" name="gateway" class="w-full min-h-[44px] rounded-lg border border-[var(--nv-border)] bg-[var(--nv-bg)] px-3.5 py-2 text-sm">
                        <option value="sandbox">درگاه آزمایشی آنی (تست لوکال)</option>
                        <option value="zarinpal">زرین‌پال (شاپرک)</option>
                    </select>
                </div>

                <button type="submit" class="w-full min-h-[44px] rounded-lg bg-[var(--nv-violet)] text-white py-3 text-sm font-semibold hover:bg-[var(--nv-violet-hover)] transition-colors">
                    پرداخت و دریافت فوری کلید لایسنس
                </button>
            </form>
        </div>

        <aside class="md:col-span-2 rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-6 space-y-4 h-fit">
            <h2 class="font-bold text-base">خلاصه سفارش</h2>
            <div class="border-b border-[var(--nv-border)] pb-3 space-y-1">
                <div class="font-semibold text-[var(--nv-violet)]">{{ $plan['name'] }}</div>
                <p class="text-xs text-[var(--nv-muted)]">{{ $plan['tagline'] }}</p>
            </div>
            <ul class="space-y-1.5 text-xs text-[var(--nv-muted)]">
                @foreach($plan['features'] as $feature)
                    <li>+ {{ $feature }}</li>
                @endforeach
            </ul>
            <div class="border-t border-[var(--nv-border)] pt-3 flex items-center justify-between font-bold">
                <span>مبلغ قابل پرداخت:</span>
                <span class="text-[var(--nv-violet)]">{{ $plan['price_label'] }}</span>
            </div>
        </aside>
    </div>
@endsection
