@extends('theme::layouts.app')

@section('content')
    @php
        $item = $product ?? [];
        $productTitle = $item['title'] ?? 'جزئیات محصول';
        $productSku = $item['sku'] ?? null;
        $productImage = $item['image'] ?? null;
        $productExcerpt = $item['excerpt'] ?? null;
        $productDescription = $item['description'] ?? null;
        $currencyLabel = $item['currency'] ?? ($currency ?? 'تومان');
        $displayPrice = $item['price_formatted'] ?? (isset($item['price']) ? number_format((float) $item['price']) : null);
        $comparePrice = $item['compare_price_formatted'] ?? null;
        $inStock = (bool) ($item['in_stock'] ?? true);
        $variantList = $variants ?? ($item['variants'] ?? []);
        $specs = $attributes ?? ($item['attributes'] ?? []);
        $formAction = $addToCartUrl ?? url('/cart/items');
    @endphp

    <article class="space-y-10">
        <nav aria-label="مسیر" class="text-xs text-[var(--nv-store-muted)] flex flex-wrap items-center gap-2">
            <a href="{{ url('/') }}" class="hover:text-[var(--nv-store-primary)]">خانه</a>
            <span aria-hidden="true">/</span>
            <a href="{{ url('/shop') }}" class="hover:text-[var(--nv-store-primary)]">فروشگاه</a>
            <span aria-hidden="true">/</span>
            <span class="text-[var(--nv-store-text)]">{{ $productTitle }}</span>
        </nav>

        <div class="grid gap-8 lg:grid-cols-12 items-start">
            <div class="lg:col-span-6 nv-store-card overflow-hidden bg-[var(--nv-store-surface-alt)]">
                @if(! empty($productImage))
                    <img
                        src="{{ $productImage }}"
                        alt="{{ $productTitle }}"
                        class="w-full aspect-square object-cover"
                    >
                @else
                    <div class="w-full aspect-square flex items-center justify-center text-[var(--nv-store-muted)]" aria-hidden="true">
                        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25">
                            <rect x="3" y="4" width="18" height="16" stroke-linecap="square" />
                            <path d="m3 16 5-5 4 4 3-3 6 6" stroke-linecap="square" />
                        </svg>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-6 nv-store-card p-6 sm:p-8 space-y-6">
                <header class="space-y-3 border-b border-[var(--nv-store-line)] pb-5">
                    <div class="flex flex-wrap items-center gap-3 text-xs">
                        @if($inStock)
                            <span class="nv-store-badge-ion rounded px-2.5 py-1 font-bold">موجود در انبار</span>
                        @else
                            <span class="rounded border border-[var(--nv-store-line)] bg-[var(--nv-store-surface-alt)] px-2.5 py-1 font-semibold text-[var(--nv-store-muted)]">ناموجود</span>
                        @endif

                        @if(! empty($productSku))
                            <span class="nv-store-mono text-[var(--nv-store-muted)]" dir="ltr">SKU: {{ $productSku }}</span>
                        @endif
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-bold text-[var(--nv-store-text)] leading-relaxed">
                        {{ $productTitle }}
                    </h1>

                    @if(! empty($productExcerpt))
                        <p class="text-sm sm:text-base text-[var(--nv-store-muted)]">
                            {{ $productExcerpt }}
                        </p>
                    @endif
                </header>

                <div class="nv-store-price space-y-1">
                    @if(! empty($comparePrice))
                        <div class="text-sm text-[var(--nv-store-muted)] line-through">
                            {{ $comparePrice }}
                        </div>
                    @endif

                    @if($displayPrice !== null)
                        <div class="text-2xl font-bold text-[var(--nv-store-text)]">
                            {{ $displayPrice }}
                            <span class="text-sm font-normal text-[var(--nv-store-muted)]">{{ $currencyLabel }}</span>
                        </div>
                    @else
                        <div class="text-base text-[var(--nv-store-muted)]">استعلام قیمت</div>
                    @endif
                </div>

                <form action="{{ $formAction }}" method="POST" class="space-y-6">
                    @csrf
                    @if(! empty($item['id']))
                        <input type="hidden" name="product_id" value="{{ $item['id'] }}">
                    @endif

                    @hasSection('product_variants')
                        <div>
                            @yield('product_variants')
                        </div>
                    @elseif(! empty($variantList))
                        <fieldset class="space-y-2.5">
                            <legend class="text-sm font-semibold text-[var(--nv-store-text)]">انتخاب تنوع</legend>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach($variantList as $index => $variant)
                                    @php
                                        $variantId = $variant['id'] ?? $index;
                                        $variantLabel = $variant['label'] ?? ($variant['title'] ?? '');
                                        $variantPrice = $variant['price_formatted'] ?? null;
                                        $variantAvailable = (bool) ($variant['in_stock'] ?? true);
                                    @endphp
                                    <label class="flex items-center justify-between gap-3 min-h-[44px] rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-bg)] px-3.5 py-2.5 text-sm cursor-pointer has-[:checked]:border-[var(--nv-store-primary)] has-[:checked]:bg-[var(--nv-store-surface-alt)] {{ $variantAvailable ? '' : 'opacity-60' }}">
                                        <span class="flex items-center gap-2.5">
                                            <input
                                                type="radio"
                                                name="variant_id"
                                                value="{{ $variantId }}"
                                                @checked($index === 0 && $variantAvailable)
                                                @disabled(! $variantAvailable)
                                                class="accent-[var(--nv-store-primary)]"
                                            >
                                            <span>{{ $variantLabel }}</span>
                                        </span>
                                        @if(! empty($variantPrice))
                                            <span class="nv-store-price text-xs text-[var(--nv-store-muted)]">{{ $variantPrice }}</span>
                                        @endif
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3">
                        <div class="w-full sm:w-28 space-y-1.5">
                            <label for="nv-product-qty" class="block text-xs font-medium text-[var(--nv-store-muted)]">تعداد</label>
                            <input
                                id="nv-product-qty"
                                type="number"
                                name="quantity"
                                value="{{ old('quantity', 1) }}"
                                min="1"
                                max="{{ $item['max_quantity'] ?? 99 }}"
                                inputmode="numeric"
                                class="nv-store-price w-full min-h-[44px] rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-bg)] px-3 text-sm text-center text-[var(--nv-store-text)]"
                            >
                        </div>

                        <button
                            type="submit"
                            @disabled(! $inStock)
                            class="flex-1 min-h-[44px] px-6 text-sm font-semibold nv-store-btn-primary disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            {{ $inStock ? 'افزودن به سبد خرید' : 'فعلاً ناموجود' }}
                        </button>
                    </div>
                </form>

                @if(! empty($specs))
                    <section class="pt-5 border-t border-[var(--nv-store-line)] space-y-3">
                        <h2 class="text-sm font-semibold text-[var(--nv-store-text)]">مشخصات فنی</h2>
                        <dl class="divide-y divide-[var(--nv-store-line)] text-sm">
                            @foreach($specs as $label => $value)
                                <div class="py-2.5 flex items-start justify-between gap-4">
                                    <dt class="text-[var(--nv-store-muted)]">{{ $label }}</dt>
                                    <dd class="font-medium text-[var(--nv-store-text)] text-end">{{ is_scalar($value) ? (string) $value : '' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif
            </div>
        </div>

        @if(! empty($productDescription))
            <section class="nv-store-card p-6 sm:p-8 space-y-4">
                <h2 class="text-lg font-bold text-[var(--nv-store-text)]">معرفی محصول</h2>
                <div class="prose dark:prose-invert max-w-none leading-relaxed text-[var(--nv-store-text)]">
                    {{ $productDescription }}
                </div>
            </section>
        @endif
    </article>
@endsection
