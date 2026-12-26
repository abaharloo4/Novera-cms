@extends('portal.layout')

@section('title', "رسید سفارش {$order->order_number}")

@section('content')
    <div class="max-w-2xl mx-auto rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-6 sm:p-8 space-y-6">
        @if($order->status === 'paid')
            <div class="space-y-2 text-center">
                <span class="inline-block rounded bg-[#C7F36B] px-3 py-1 text-xs font-semibold text-[#111521]">
                    پرداخت موفق
                </span>
                <h1 class="text-2xl font-bold">سفارش شما با موفقیت ثبت و لایسنس صادر شد</h1>
                <p class="text-sm text-[var(--nv-muted)]">شماره سفارش: <span class="font-mono" dir="ltr">{{ $order->order_number }}</span> | پلن: {{ $plan['name'] }}</p>
            </div>

            @if($rawKey)
                <div class="rounded-xl border-2 border-[var(--nv-violet)] bg-[#111521] text-[#F4F6FA] p-5 space-y-2 text-center">
                    <div class="text-xs font-semibold text-[#C7F36B]">کلید لایسنس شما (لطفاً همین الان یادداشت کنید، فقط یک‌بار نمایش داده می‌شود)</div>
                    <div class="font-mono text-lg sm:text-xl font-bold tracking-wider select-all" dir="ltr">
                        {{ $rawKey }}
                    </div>
                    @if($order->domain)
                        <div class="text-xs text-[#9BA6B8] pt-1">
                            دامنه متصل‌شده: <span class="font-mono font-semibold text-[#78C9D4]" dir="ltr">{{ $order->domain }}</span>
                        </div>
                    @endif
                </div>
            @endif

            <div class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface-alt)] p-5 space-y-3 text-sm">
                <h2 class="font-bold">راهنمای فعال‌سازی در ۳ مرحله:</h2>
                <ol class="list-decimal list-inside space-y-1.5 text-[var(--nv-muted)]">
                    <li>وارد <a href="{{ route('portal.index') }}" class="text-[var(--nv-violet)] underline">پرتال مشتریان</a> شوید و فایل ZIP افزونه را دانلود کنید.</li>
                    <li>در پنل ادمین CMS خود به بخش «افزونه‌ها» بروید و فایل ZIP را نصب و فعال کنید.</li>
                    <li>روی «فعال‌سازی لایسنس» کلیک کرده و کلید بالا را وارد نمایید.</li>
                </ol>
            </div>

            <div class="flex flex-wrap justify-center gap-3">
                <a href="{{ route('portal.index') }}" class="inline-flex items-center justify-center min-h-[44px] rounded-lg bg-[var(--nv-violet)] text-white px-6 py-2.5 text-sm font-semibold hover:bg-[var(--nv-violet-hover)]">
                    ورود به پرتال مشتریان و دانلود افزونه
                </a>
                <a href="{{ route('landing') }}" class="inline-flex items-center justify-center min-h-[44px] rounded-lg border border-[var(--nv-border)] px-5 py-2.5 text-sm hover:bg-[var(--nv-surface-alt)]">
                    بازگشت به صفحه اصلی
                </a>
            </div>
        @else
            <div class="text-center space-y-3">
                <h1 class="text-xl font-bold text-red-600 dark:text-red-400">پرداخت ناموفق یا لغو شد</h1>
                <p class="text-sm text-[var(--nv-muted)]">شماره سفارش: <span class="font-mono" dir="ltr">{{ $order->order_number }}</span></p>
                <a href="{{ route('checkout.show', $plan['slug']) }}" class="inline-flex items-center justify-center min-h-[44px] rounded-lg bg-[var(--nv-violet)] text-white px-5 py-2.5 text-sm font-semibold">
                    تلاش مجدد
                </a>
            </div>
        @endif
    </div>
@endsection
