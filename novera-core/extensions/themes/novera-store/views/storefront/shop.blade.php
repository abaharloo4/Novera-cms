@extends('theme::layouts.app')

@section('content')
    @php
        $items = collect($products ?? []);
        $currencyLabel = $currency ?? 'تومان';
    @endphp

    <section class="space-y-8">
        <header class="border-b border-[var(--nv-store-line)] pb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div class="space-y-2">
                <h1 class="text-2xl sm:text-3xl font-bold text-[var(--nv-store-text)]">
                    {{ $heading ?? 'فروشگاه' }}
                </h1>
                @if(! empty($subheading))
                    <p class="text-sm sm:text-base text-[var(--nv-store-muted)]">
                        {{ $subheading }}
                    </p>
                @endif
            </div>

            @if($items->isNotEmpty())
                <div class="text-sm text-[var(--nv-store-muted)] nv-store-price shrink-0">
                    {{ $totalCount ?? $items->count() }} محصول
                </div>
            @endif
        </header>

        @hasSection('shop_filters')
            <div class="nv-store-card p-4">
                @yield('shop_filters')
            </div>
        @endif

        @if($items->isEmpty())
            <div class="nv-store-card px-6 py-14 text-center space-y-3">
                <div class="mx-auto w-12 h-12 rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-surface-alt)] flex items-center justify-center text-[var(--nv-store-muted)]" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path d="M4 7h16v12H4z" stroke-linecap="square" />
                        <path d="M8 7V5a4 4 0 0 1 8 0v2" stroke-linecap="square" />
                    </svg>
                </div>
                <h2 class="text-base font-semibold text-[var(--nv-store-text)]">
                    محصولی برای نمایش وجود ندارد
                </h2>
                <p class="text-sm text-[var(--nv-store-muted)] max-w-md mx-auto">
                    در حال حاضر محصولی در این بخش ثبت یا منتشر نشده است. می‌توانید بعداً دوباره سر بزنید.
                </p>
                <div class="pt-2">
                    <a href="{{ url('/') }}" class="inline-flex items-center justify-center min-h-[44px] px-5 text-sm font-medium rounded-md border border-[var(--nv-store-line)] hover:bg-[var(--nv-store-surface-alt)] transition-colors">
                        بازگشت به صفحه اصلی
                    </a>
                </div>
            </div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach($items as $product)
                    @php
                        $productUrl = $product['url'] ?? url('/shop/'.($product['slug'] ?? ''));
                        $productTitle = $product['title'] ?? '';
                        $productImage = $product['image'] ?? null;
                        $productExcerpt = $product['excerpt'] ?? null;
                        $productBadge = $product['badge'] ?? null;
                        $inStock = (bool) ($product['in_stock'] ?? true);
                        $comparePrice = $product['compare_price_formatted'] ?? null;
                        $displayPrice = $product['price_formatted'] ?? (isset($product['price']) ? number_format((float) $product['price']) : null);
                    @endphp

                    <article class="nv-store-card flex flex-col overflow-hidden group hover:border-[var(--nv-store-primary)] transition-colors">
                        <a href="{{ $productUrl }}" class="block aspect-[4/3] bg-[var(--nv-store-surface-alt)] relative overflow-hidden border-b border-[var(--nv-store-line)]">
                            @if(! empty($productImage))
                                <img
                                    src="{{ $productImage }}"
                                    alt="{{ $productTitle }}"
                                    loading="lazy"
                                    class="w-full h-full object-cover"
                                >
                            @else
                                <div class="w-full h-full flex items-center justify-center text-[var(--nv-store-muted)]" aria-hidden="true">
                                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25">
                                        <rect x="3" y="4" width="18" height="16" stroke-linecap="square" />
                                        <path d="m3 16 5-5 4 4 3-3 6 6" stroke-linecap="square" />
                                    </svg>
                                </div>
                            @endif

                            @if(! empty($productBadge))
                                <span class="nv-store-badge-ion absolute top-3 start-3 rounded px-2 py-1 text-xs font-bold">
                                    {{ $productBadge }}
                                </span>
                            @elseif(! $inStock)
                                <span class="absolute top-3 start-3 rounded bg-[var(--nv-store-surface)] border border-[var(--nv-store-line)] px-2 py-1 text-xs font-semibold text-[var(--nv-store-muted)]">
                                    ناموجود
                                </span>
                            @endif
                        </a>

                        <div class="p-4 flex flex-col flex-1 gap-3">
                            <div class="space-y-1.5 flex-1">
                                <h2 class="text-base font-semibold text-[var(--nv-store-text)] leading-relaxed">
                                    <a href="{{ $productUrl }}" class="hover:text-[var(--nv-store-primary)] transition-colors">
                                        {{ $productTitle }}
                                    </a>
                                </h2>
                                @if(! empty($productExcerpt))
                                    <p class="text-sm text-[var(--nv-store-muted)] line-clamp-2">
                                        {{ $productExcerpt }}
                                    </p>
                                @endif
                            </div>

                            <div class="pt-3 border-t border-[var(--nv-store-line)] flex items-end justify-between gap-3">
                                <div class="nv-store-price space-y-0.5">
                                    @if(! empty($comparePrice))
                                        <div class="text-xs text-[var(--nv-store-muted)] line-through">
                                            {{ $comparePrice }}
                                        </div>
                                    @endif

                                    @hasSection('price_slot')
                                        @yield('price_slot')
                                    @elseif($displayPrice !== null)
                                        <div class="text-base font-bold text-[var(--nv-store-text)]">
                                            {{ $displayPrice }}
                                            <span class="text-xs font-normal text-[var(--nv-store-muted)]">{{ $product['currency'] ?? $currencyLabel }}</span>
                                        </div>
                                    @else
                                        <div class="text-sm text-[var(--nv-store-muted)]">استعلام قیمت</div>
                                    @endif
                                </div>

                                <a
                                    href="{{ $productUrl }}"
                                    class="inline-flex items-center justify-center min-h-[44px] px-3.5 text-xs font-semibold rounded-md border border-[var(--nv-store-line)] hover:border-[var(--nv-store-primary)] hover:text-[var(--nv-store-primary)] transition-colors shrink-0"
                                >
                                    مشاهده
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if(isset($paginator) && $paginator !== null)
                <div class="pt-4">
                    {{ $paginator->links() }}
                </div>
            @endif
        @endif
    </section>
@endsection
