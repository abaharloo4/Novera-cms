@extends('theme::layouts.app')

@section('content')
    @php
        $items = collect($cartItems ?? ($items ?? []));
        $currencyLabel = $currency ?? 'تومان';
        $subtotalDisplay = $subtotalFormatted ?? (isset($subtotal) ? number_format((float) $subtotal) : '0');
        $discountDisplay = $discountFormatted ?? (isset($discount) && (float) $discount > 0 ? number_format((float) $discount) : null);
        $shippingDisplay = $shippingFormatted ?? (isset($shipping) && (float) $shipping > 0 ? number_format((float) $shipping) : null);
        $totalDisplay = $totalFormatted ?? (isset($total) ? number_format((float) $total) : $subtotalDisplay);
        $proceedUrl = $checkoutUrl ?? url('/checkout');
    @endphp

    <section class="space-y-8">
        <header class="border-b border-[var(--nv-store-line)] pb-6 flex items-end justify-between gap-4">
            <h1 class="text-2xl sm:text-3xl font-bold text-[var(--nv-store-text)]">سبد خرید</h1>
            @if($items->isNotEmpty())
                <span class="text-sm text-[var(--nv-store-muted)] nv-store-price">{{ $items->count() }} قلم کالا</span>
            @endif
        </header>

        @if($items->isEmpty())
            <div class="nv-store-card px-6 py-14 text-center space-y-4">
                <h2 class="text-lg font-semibold text-[var(--nv-store-text)]">سبد خرید شما خالی است</h2>
                <p class="text-sm text-[var(--nv-store-muted)] max-w-md mx-auto">
                    برای افزودن محصول، به صفحه فروشگاه سر بزنید و اقلام مورد نظر خود را انتخاب کنید.
                </p>
                <div class="pt-2">
                    <a href="{{ url('/shop') }}" class="inline-flex items-center justify-center min-h-[44px] px-6 text-sm font-semibold nv-store-btn-primary">
                        مشاهده فروشگاه
                    </a>
                </div>
            </div>
        @else
            <div class="grid gap-8 lg:grid-cols-12 items-start">
                <div class="lg:col-span-8 nv-store-card overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-start border-collapse">
                            <thead class="border-b border-[var(--nv-store-line)] bg-[var(--nv-store-surface-alt)] text-[var(--nv-store-muted)]">
                                <tr>
                                    <th scope="col" class="py-3.5 px-4 text-start font-semibold">محصول</th>
                                    <th scope="col" class="py-3.5 px-4 text-start font-semibold whitespace-nowrap">قیمت واحد</th>
                                    <th scope="col" class="py-3.5 px-4 text-start font-semibold whitespace-nowrap">تعداد</th>
                                    <th scope="col" class="py-3.5 px-4 text-start font-semibold whitespace-nowrap">جمع</th>
                                    <th scope="col" class="py-3.5 px-4 text-end font-semibold">حذف</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--nv-store-line)]">
                                @foreach($items as $row)
                                    @php
                                        $rowId = $row['id'] ?? '';
                                        $rowTitle = $row['title'] ?? '';
                                        $rowVariant = $row['variant_label'] ?? null;
                                        $rowUrl = $row['url'] ?? null;
                                        $rowImage = $row['image'] ?? null;
                                        $rowQty = (int) ($row['quantity'] ?? 1);
                                        $rowUnitPrice = $row['unit_price_formatted'] ?? (isset($row['unit_price']) ? number_format((float) $row['unit_price']) : '0');
                                        $rowLineTotal = $row['total_formatted'] ?? (isset($row['total']) ? number_format((float) $row['total']) : $rowUnitPrice);
                                        $updateUrl = $row['update_url'] ?? url('/cart/items/'.$rowId);
                                        $removeUrl = $row['remove_url'] ?? url('/cart/items/'.$rowId);
                                    @endphp
                                    <tr>
                                        <td class="py-4 px-4">
                                            <div class="flex items-center gap-3 min-w-[200px]">
                                                <div class="w-14 h-14 rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-surface-alt)] overflow-hidden shrink-0">
                                                    @if(! empty($rowImage))
                                                        <img src="{{ $rowImage }}" alt="{{ $rowTitle }}" class="w-full h-full object-cover">
                                                    @endif
                                                </div>
                                                <div class="space-y-0.5 min-w-0">
                                                    @if(! empty($rowUrl))
                                                        <a href="{{ $rowUrl }}" class="font-semibold text-[var(--nv-store-text)] hover:text-[var(--nv-store-primary)] transition-colors block truncate">
                                                            {{ $rowTitle }}
                                                        </a>
                                                    @else
                                                        <span class="font-semibold text-[var(--nv-store-text)] block truncate">{{ $rowTitle }}</span>
                                                    @endif
                                                    @if(! empty($rowVariant))
                                                        <div class="text-xs text-[var(--nv-store-muted)]">{{ $rowVariant }}</div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-4 nv-store-price whitespace-nowrap text-[var(--nv-store-muted)]">
                                            {{ $rowUnitPrice }} {{ $currencyLabel }}
                                        </td>
                                        <td class="py-4 px-4 whitespace-nowrap">
                                            <form action="{{ $updateUrl }}" method="POST" class="inline-flex items-center gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <label for="qty-{{ $rowId }}" class="sr-only">تعداد {{ $rowTitle }}</label>
                                                <input
                                                    id="qty-{{ $rowId }}"
                                                    type="number"
                                                    name="quantity"
                                                    value="{{ $rowQty }}"
                                                    min="1"
                                                    max="99"
                                                    inputmode="numeric"
                                                    class="nv-store-price w-16 min-h-[40px] rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-bg)] px-2 text-center text-sm"
                                                >
                                                <button type="submit" class="min-h-[40px] px-2.5 rounded-md border border-[var(--nv-store-line)] text-xs font-medium hover:bg-[var(--nv-store-surface-alt)] transition-colors">
                                                    بروزرسانی
                                                </button>
                                            </form>
                                        </td>
                                        <td class="py-4 px-4 nv-store-price whitespace-nowrap font-semibold text-[var(--nv-store-text)]">
                                            {{ $rowLineTotal }} {{ $currencyLabel }}
                                        </td>
                                        <td class="py-4 px-4 text-end whitespace-nowrap">
                                            <form action="{{ $removeUrl }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="حذف {{ $rowTitle }}" class="min-h-[40px] px-2.5 rounded-md text-xs font-medium text-[var(--nv-color-danger,#B42318)] hover:bg-[var(--nv-color-danger-bg,#FEF3F2)] transition-colors">
                                                    حذف
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <aside class="lg:col-span-4 nv-store-card p-6 space-y-5 lg:sticky lg:top-24">
                    <h2 class="text-base font-bold text-[var(--nv-store-text)] border-b border-[var(--nv-store-line)] pb-3">
                        خلاصه سفارش
                    </h2>

                    <dl class="space-y-3 text-sm">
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

                    <div class="space-y-2.5 pt-2">
                        <a href="{{ $proceedUrl }}" class="w-full inline-flex items-center justify-center min-h-[44px] px-5 text-sm font-semibold nv-store-btn-primary">
                            ادامه جهت تسویه‌حساب
                        </a>
                        <a href="{{ url('/shop') }}" class="w-full inline-flex items-center justify-center min-h-[44px] px-5 text-sm font-medium rounded-md border border-[var(--nv-store-line)] hover:bg-[var(--nv-store-surface-alt)] transition-colors">
                            بازگشت به فروشگاه
                        </a>
                    </div>
                </aside>
            </div>
        @endif
    </section>
@endsection
