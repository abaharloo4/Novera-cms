@extends('theme::layouts.app')

@section('content')
    @php
        $items = collect($cartItems ?? ($items ?? []));
        $gatewayList = collect($gateways ?? []);
        $currencyLabel = $currency ?? 'تومان';
        $subtotalDisplay = $subtotalFormatted ?? (isset($subtotal) ? number_format((float) $subtotal) : '0');
        $shippingDisplay = $shippingFormatted ?? (isset($shipping) && (float) $shipping > 0 ? number_format((float) $shipping) : null);
        $discountDisplay = $discountFormatted ?? (isset($discount) && (float) $discount > 0 ? number_format((float) $discount) : null);
        $totalDisplay = $totalFormatted ?? (isset($total) ? number_format((float) $total) : $subtotalDisplay);
        $formAction = $checkoutAction ?? url('/checkout');
    @endphp

    <section class="space-y-8">
        <header class="border-b border-[var(--nv-store-line)] pb-6 space-y-2">
            <nav aria-label="مسیر" class="text-xs text-[var(--nv-store-muted)] flex items-center gap-2">
                <a href="{{ url('/') }}" class="hover:text-[var(--nv-store-primary)]">خانه</a>
                <span aria-hidden="true">/</span>
                <a href="{{ url('/cart') }}" class="hover:text-[var(--nv-store-primary)]">سبد خرید</a>
                <span aria-hidden="true">/</span>
                <span class="text-[var(--nv-store-text)]">تسویه‌حساب</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-bold text-[var(--nv-store-text)]">تسویه‌حساب و ثبت سفارش</h1>
        </header>

        @if(isset($errors) && $errors->any())
            <div role="alert" class="rounded-md border border-[var(--nv-color-danger,#B42318)] bg-[var(--nv-color-danger-bg,#FEF3F2)] p-4 text-sm text-[var(--nv-color-danger,#B42318)] space-y-1">
                <p class="font-semibold">لطفاً خطاهای زیر را بررسی کنید:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ $formAction }}" method="POST" class="grid gap-8 lg:grid-cols-12 items-start">
            @csrf

            <div class="lg:col-span-8 space-y-6">
                <fieldset class="nv-store-card p-6 space-y-5">
                    <legend class="text-base font-bold text-[var(--nv-store-text)]">اطلاعات گیرنده و ارسال</legend>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label for="shipping_name" class="block text-sm font-medium text-[var(--nv-store-text)]">نام و نام خانوادگی</label>
                            <input
                                id="shipping_name"
                                name="shipping_name"
                                type="text"
                                required
                                value="{{ old('shipping_name') }}"
                                autocomplete="name"
                                class="w-full min-h-[44px] rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-bg)] px-3.5 text-sm text-[var(--nv-store-text)]"
                            >
                        </div>

                        <div class="space-y-1.5">
                            <label for="shipping_phone" class="block text-sm font-medium text-[var(--nv-store-text)]">شماره همراه</label>
                            <input
                                id="shipping_phone"
                                name="shipping_phone"
                                type="tel"
                                required
                                dir="ltr"
                                inputmode="tel"
                                placeholder="09120000000"
                                value="{{ old('shipping_phone') }}"
                                autocomplete="tel"
                                class="nv-store-price w-full min-h-[44px] rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-bg)] px-3.5 text-sm text-start text-[var(--nv-store-text)]"
                            >
                        </div>

                        <div class="space-y-1.5">
                            <label for="shipping_province" class="block text-sm font-medium text-[var(--nv-store-text)]">استان</label>
                            <input
                                id="shipping_province"
                                name="shipping_province"
                                type="text"
                                required
                                value="{{ old('shipping_province') }}"
                                class="w-full min-h-[44px] rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-bg)] px-3.5 text-sm text-[var(--nv-store-text)]"
                            >
                        </div>

                        <div class="space-y-1.5">
                            <label for="shipping_city" class="block text-sm font-medium text-[var(--nv-store-text)]">شهر</label>
                            <input
                                id="shipping_city"
                                name="shipping_city"
                                type="text"
                                required
                                value="{{ old('shipping_city') }}"
                                class="w-full min-h-[44px] rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-bg)] px-3.5 text-sm text-[var(--nv-store-text)]"
                            >
                        </div>

                        <div class="space-y-1.5 sm:col-span-2">
                            <label for="shipping_postal_code" class="block text-sm font-medium text-[var(--nv-store-text)]">کد پستی ۱۰ رقمی</label>
                            <input
                                id="shipping_postal_code"
                                name="shipping_postal_code"
                                type="text"
                                required
                                dir="ltr"
                                inputmode="numeric"
                                maxlength="10"
                                value="{{ old('shipping_postal_code') }}"
                                autocomplete="postal-code"
                                class="nv-store-price w-full sm:w-64 min-h-[44px] rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-bg)] px-3.5 text-sm text-start text-[var(--nv-store-text)]"
                            >
                        </div>

                        <div class="space-y-1.5 sm:col-span-2">
                            <label for="shipping_address" class="block text-sm font-medium text-[var(--nv-store-text)]">نشانی دقیق پستی</label>
                            <textarea
                                id="shipping_address"
                                name="shipping_address"
                                rows="3"
                                required
                                autocomplete="street-address"
                                class="w-full rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-bg)] px-3.5 py-2.5 text-sm text-[var(--nv-store-text)] leading-relaxed"
                            >{{ old('shipping_address') }}</textarea>
                        </div>

                        <div class="space-y-1.5 sm:col-span-2">
                            <label for="order_note" class="block text-sm font-medium text-[var(--nv-store-text)]">یادداشت سفارش (اختیاری)</label>
                            <textarea
                                id="order_note"
                                name="order_note"
                                rows="2"
                                class="w-full rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-bg)] px-3.5 py-2.5 text-sm text-[var(--nv-store-text)] leading-relaxed"
                            >{{ old('order_note') }}</textarea>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="nv-store-card p-6 space-y-4">
                    <legend class="text-base font-bold text-[var(--nv-store-text)]">انتخاب درگاه پرداخت</legend>

                    @if($gatewayList->isEmpty())
                        <p class="text-sm text-[var(--nv-store-muted)] rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-surface-alt)] px-4 py-3">
                            در حال حاضر درگاه پرداخت فعالی پیکربندی نشده است.
                        </p>
                    @else
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach($gatewayList as $index => $gateway)
                                @php
                                    $gatewayId = $gateway['id'] ?? $gateway['slug'] ?? $index;
                                    $gatewayName = $gateway['name'] ?? $gateway['title'] ?? '';
                                    $gatewayDesc = $gateway['description'] ?? null;
                                    $isSelected = old('payment_gateway') !== null
                                        ? old('payment_gateway') === (string) $gatewayId
                                        : $index === 0;
                                @endphp
                                <label class="flex items-start gap-3 min-h-[44px] rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-bg)] p-4 cursor-pointer has-[:checked]:border-[var(--nv-store-primary)] has-[:checked]:bg-[var(--nv-store-surface-alt)] transition-colors">
                                    <input
                                        type="radio"
                                        name="payment_gateway"
                                        value="{{ $gatewayId }}"
                                        required
                                        @checked($isSelected)
                                        class="mt-1 accent-[var(--nv-store-primary)]"
                                    >
                                    <span class="space-y-0.5">
                                        <span class="block text-sm font-semibold text-[var(--nv-store-text)]">{{ $gatewayName }}</span>
                                        @if(! empty($gatewayDesc))
                                            <span class="block text-xs text-[var(--nv-store-muted)]">{{ $gatewayDesc }}</span>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </fieldset>
            </div>

            <aside class="lg:col-span-4 nv-store-card p-6 space-y-5 lg:sticky lg:top-24">
                <h2 class="text-base font-bold text-[var(--nv-store-text)] border-b border-[var(--nv-store-line)] pb-3">
                    خلاصه سفارش
                </h2>

                @if($items->isNotEmpty())
                    <ul class="divide-y divide-[var(--nv-store-line)] text-sm">
                        @foreach($items as $row)
                            <li class="py-2.5 flex items-start justify-between gap-3">
                                <span class="text-[var(--nv-store-text)]">
                                    {{ $row['title'] ?? '' }}
                                    <span class="text-xs text-[var(--nv-store-muted)] nv-store-price">× {{ (int) ($row['quantity'] ?? 1) }}</span>
                                </span>
                                <span class="nv-store-price whitespace-nowrap text-[var(--nv-store-muted)]">
                                    {{ $row['total_formatted'] ?? (isset($row['total']) ? number_format((float) $row['total']) : '') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <dl class="space-y-3 text-sm border-t border-[var(--nv-store-line)] pt-4">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-[var(--nv-store-muted)]">جمع کل اقلام</dt>
                        <dd class="nv-store-price font-medium text-[var(--nv-store-text)]">{{ $subtotalDisplay }} {{ $currencyLabel }}</dd>
                    </div>
                    @if($discountDisplay !== null)
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-[var(--nv-store-muted)]">تخفیف</dt>
                            <dd class="nv-store-price font-medium text-[var(--nv-color-success,#146C43)]">− {{ $discountDisplay }} {{ $currencyLabel }}</dd>
                        </div>
                    @endif
                    @if($shippingDisplay !== null)
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-[var(--nv-store-muted)]">هزینه ارسال</dt>
                            <dd class="nv-store-price font-medium text-[var(--nv-store-text)]">{{ $shippingDisplay }} {{ $currencyLabel }}</dd>
                        </div>
                    @endif
                    <div class="pt-3 border-t border-[var(--nv-store-line)] flex items-center justify-between gap-4">
                        <dt class="font-bold text-[var(--nv-store-text)]">مبلغ قابل پرداخت</dt>
                        <dd class="nv-store-price text-lg font-bold text-[var(--nv-store-text)]">{{ $totalDisplay }} <span class="text-xs font-normal text-[var(--nv-store-muted)]">{{ $currencyLabel }}</span></dd>
                    </div>
                </dl>

                <button
                    type="submit"
                    class="w-full min-h-[44px] px-6 text-sm font-semibold nv-store-btn-primary"
                >
                    ثبت و پرداخت سفارش
                </button>

                <p class="text-xs text-[var(--nv-store-muted)] text-center">
                    با ثبت سفارش، قوانین و شرایط فروشگاه را می‌پذیرید.
                </p>
            </aside>
        </form>
    </section>
@endsection
