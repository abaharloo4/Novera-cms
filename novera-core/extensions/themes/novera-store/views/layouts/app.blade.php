@php
    $locale = isset($page) ? ($page->locale ?? 'fa') : app()->getLocale();
    $direction = isset($page) ? ($page->direction ?? 'rtl') : ($locale === 'en' ? 'ltr' : 'rtl');
    $docTitle = isset($page) ? ($page->title ?? '') : ($title ?? 'فروشگاه نورا');
    $metaDesc = isset($page) ? ($page->metaDescription ?? null) : ($metaDescription ?? null);
    $hreflangs = isset($page) ? ($page->hreflangs ?? []) : [];
    $compiledCss = isset($page) ? ($page->compiledCss ?? '') : '';
    $compiledHtml = isset($page) ? ($page->compiledHtml ?? '') : '';
    $cartItemCount = (int) ($cartCount ?? 0);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $docTitle }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/estedad/index.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/space-grotesk/index.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/ibm-plex-mono/index.css') }}">
    @if(! empty($metaDesc))
        <meta name="description" content="{{ $metaDesc }}">
    @endif
    @foreach($hreflangs as $lang => $url)
        <link rel="alternate" hreflang="{{ $lang }}" href="{{ $url }}">
    @endforeach
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style nonce="{{ $cspNonce ?? '' }}">
        {!! $themeTokensCss ?? '' !!}
        :root {
            --nv-store-line: var(--nv-color-border, var(--nv-border, #D5DCE6));
            --nv-store-surface: var(--nv-color-surface, var(--nv-surface, #FFFFFF));
            --nv-store-surface-alt: var(--nv-color-surface-alt, var(--nv-surface-alt, #EAEFF6));
            --nv-store-bg: var(--nv-color-bg, var(--nv-bg, #F4F6FA));
            --nv-store-text: var(--nv-color-text, var(--nv-text, #111521));
            --nv-store-muted: var(--nv-color-muted, var(--nv-muted, #525D73));
            --nv-store-primary: var(--nv-color-primary, var(--nv-violet, #6658E8));
            --nv-store-primary-hover: var(--nv-color-primary-hover, var(--nv-violet-hover, #5345D6));
            --nv-store-accent: var(--nv-color-accent, var(--nv-ion, #C7F36B));
            --nv-store-accent-ink: var(--nv-color-accent-ink, #111521);
        }
        html {
            background: var(--nv-store-bg);
            color: var(--nv-store-text);
        }
        body {
            margin: 0;
            background: var(--nv-store-bg);
            color: var(--nv-store-text);
            font-family: var(--nv-font-sans, 'Estedad', 'Vazirmatn', system-ui, sans-serif);
            line-height: 1.7;
            letter-spacing: 0;
            overflow-x: hidden;
        }
        .nv-container {
            max-inline-size: var(--nv-space-container, 78rem);
            margin-inline: auto;
            padding-inline: 1.25rem;
        }
        .nv-store-price {
            font-variant-numeric: tabular-nums;
            font-feature-settings: "tnum" 1;
        }
        .nv-store-mono {
            font-family: var(--nv-font-mono, 'IBM Plex Mono', ui-monospace, monospace);
        }
        .nv-store-card {
            background: var(--nv-store-surface);
            border: 1px solid var(--nv-store-line);
            border-radius: var(--nv-radius-md, 0.5rem);
        }
        .nv-store-btn-primary {
            background: var(--nv-store-primary);
            color: #FFFFFF;
            border-radius: var(--nv-radius-md, 0.5rem);
            transition: background-color 150ms ease;
        }
        .nv-store-btn-primary:hover {
            background: var(--nv-store-primary-hover);
        }
        .nv-store-badge-ion {
            background: var(--nv-store-accent);
            color: var(--nv-store-accent-ink);
        }
        {!! $compiledCss !!}
    </style>
</head>
<body class="min-h-screen flex flex-col antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:start-3 focus:z-50 focus:rounded-md focus:bg-[var(--nv-store-primary)] focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        پرش به محتوای اصلی
    </a>

    <header class="border-b border-[var(--nv-store-line)] bg-[var(--nv-store-surface)] sticky top-0 z-40" x-data="noveraMobileMenu" @keydown.escape.window="close">
        <div class="nv-container flex items-center justify-between h-16 gap-4">
            <div class="flex items-center gap-6 min-w-0">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 min-h-[44px] rounded-md shrink-0">
                    <x-novera-logo :size="28" />
                </a>
                <nav aria-label="منوی فروشگاه" class="hidden md:flex items-center gap-1 text-sm font-medium text-[var(--nv-store-muted)]">
                    @if(isset($headerMenu) && $headerMenu->items->isNotEmpty())
                        @foreach($headerMenu->items as $item)
                            <a href="{{ $item->url }}" target="{{ $item->target }}" class="inline-flex items-center min-h-[44px] px-3 rounded-md hover:text-[var(--nv-store-text)] hover:bg-[var(--nv-store-surface-alt)] transition-colors">
                                {{ $item->label }}
                            </a>
                        @endforeach
                    @else
                        <a href="{{ url('/') }}" class="inline-flex items-center min-h-[44px] px-3 rounded-md hover:text-[var(--nv-store-text)] hover:bg-[var(--nv-store-surface-alt)] transition-colors">خانه</a>
                        <a href="{{ url('/shop') }}" class="inline-flex items-center min-h-[44px] px-3 rounded-md hover:text-[var(--nv-store-text)] hover:bg-[var(--nv-store-surface-alt)] transition-colors">فروشگاه</a>
                        <a href="{{ url('/blog') }}" class="inline-flex items-center min-h-[44px] px-3 rounded-md hover:text-[var(--nv-store-text)] hover:bg-[var(--nv-store-surface-alt)] transition-colors">وبلاگ</a>
                    @endif
                </nav>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <div class="relative hidden lg:block" x-data="noveraSearchBox" @click.outside="close">
                    <form action="{{ url('/search') }}" method="get" class="flex items-center">
                        <label for="nv-store-search" class="sr-only">جستجو در فروشگاه</label>
                        <input
                            id="nv-store-search"
                            type="search"
                            name="q"
                            x-model="query"
                            @input.debounce.300ms="fetchResults"
                            placeholder="جستجوی محصول..."
                            class="w-48 xl:w-56 min-h-[44px] rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-bg)] px-3 py-1.5 text-sm text-[var(--nv-store-text)] placeholder:text-[var(--nv-store-muted)]"
                        >
                    </form>
                    <div x-show="open" x-cloak class="absolute end-0 mt-1 w-64 nv-store-card z-50 p-2">
                        <template x-for="item in results" :key="item.url">
                            <a :href="item.url" class="flex items-center min-h-[40px] px-3 py-2 text-sm rounded hover:bg-[var(--nv-store-surface-alt)]" x-text="item.title"></a>
                        </template>
                    </div>
                </div>

                <a
                    href="{{ url('/cart') }}"
                    aria-label="سبد خرید"
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] min-w-[44px] rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-surface)] px-3 text-xs font-semibold hover:bg-[var(--nv-store-surface-alt)] transition-colors"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path d="M3 4h2l2.4 10.2a2 2 0 0 0 2 1.5h7.6a2 2 0 0 0 2-1.6L21 7H6" stroke-linecap="square" stroke-linejoin="miter" />
                        <circle cx="9.5" cy="19.5" r="1.25" />
                        <circle cx="17.5" cy="19.5" r="1.25" />
                    </svg>
                    <span class="hidden sm:inline">سبد خرید</span>
                    @if($cartItemCount > 0)
                        <span class="nv-store-badge-ion nv-store-price inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded text-[11px] font-bold">
                            {{ $cartItemCount }}
                        </span>
                    @endif
                </a>

                <button
                    type="button"
                    x-data="noveraTheme"
                    @click="toggle"
                    x-text="label"
                    class="hidden sm:inline-flex items-center justify-center min-h-[44px] rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-surface)] px-3 text-xs font-medium hover:bg-[var(--nv-store-surface-alt)] transition-colors"
                ></button>

                @auth('member')
                    <a href="{{ route('novera.account.index') }}" class="hidden sm:inline-flex items-center justify-center min-h-[44px] px-3.5 text-xs font-semibold nv-store-btn-primary">
                        حساب کاربری
                    </a>
                @else
                    <a href="{{ route('novera.account.login') }}" class="hidden sm:inline-flex items-center justify-center min-h-[44px] rounded-md border border-[var(--nv-store-line)] px-3.5 text-xs font-medium hover:bg-[var(--nv-store-surface-alt)] transition-colors">
                        ورود
                    </a>
                @endauth

                <button
                    type="button"
                    @click="toggle"
                    :aria-expanded="open"
                    aria-controls="store-mobile-nav"
                    aria-label="باز کردن منو"
                    class="md:hidden inline-flex items-center justify-center gap-1.5 min-h-[44px] min-w-[44px] rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-surface)] px-3 text-xs font-semibold"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="square" />
                    </svg>
                    <span>منو</span>
                </button>
            </div>
        </div>

        <nav id="store-mobile-nav" x-show="open" x-cloak aria-label="منوی موبایل" class="md:hidden border-t border-[var(--nv-store-line)] bg-[var(--nv-store-surface)] px-5 py-4 flex flex-col gap-1 text-sm">
            @if(isset($headerMenu) && $headerMenu->items->isNotEmpty())
                @foreach($headerMenu->items as $item)
                    <a href="{{ $item->url }}" target="{{ $item->target }}" @click="close" class="flex items-center min-h-[44px] px-3 rounded-md hover:bg-[var(--nv-store-surface-alt)]">{{ $item->label }}</a>
                @endforeach
            @else
                <a href="{{ url('/') }}" @click="close" class="flex items-center min-h-[44px] px-3 rounded-md hover:bg-[var(--nv-store-surface-alt)]">خانه</a>
                <a href="{{ url('/shop') }}" @click="close" class="flex items-center min-h-[44px] px-3 rounded-md hover:bg-[var(--nv-store-surface-alt)]">فروشگاه</a>
                <a href="{{ url('/cart') }}" @click="close" class="flex items-center min-h-[44px] px-3 rounded-md hover:bg-[var(--nv-store-surface-alt)]">سبد خرید</a>
                <a href="{{ url('/blog') }}" @click="close" class="flex items-center min-h-[44px] px-3 rounded-md hover:bg-[var(--nv-store-surface-alt)]">وبلاگ</a>
            @endif
            <div class="pt-3 mt-2 border-t border-[var(--nv-store-line)] flex flex-col gap-2">
                <button
                    type="button"
                    x-data="noveraTheme"
                    @click="toggle"
                    x-text="label"
                    class="w-full min-h-[44px] rounded-md border border-[var(--nv-store-line)] px-3 text-xs font-medium text-start hover:bg-[var(--nv-store-surface-alt)]"
                ></button>
                @auth('member')
                    <a href="{{ route('novera.account.index') }}" @click="close" class="flex items-center justify-center min-h-[44px] text-xs font-semibold nv-store-btn-primary">حساب کاربری</a>
                @else
                    <a href="{{ route('novera.account.login') }}" @click="close" class="flex items-center justify-center min-h-[44px] rounded-md border border-[var(--nv-store-line)] text-xs font-medium">ورود / ثبت‌نام</a>
                @endauth
            </div>
        </nav>
    </header>

    <main id="main-content" class="nv-container flex-1 py-8">
        @if(session('status'))
            <div role="status" class="mb-6 rounded-md border border-[var(--nv-store-line)] bg-[var(--nv-store-surface)] px-4 py-3 text-sm font-medium">
                {{ session('status') }}
            </div>
        @endif

        @hasSection('content')
            @yield('content')
        @else
            {!! $compiledHtml !!}
        @endif
    </main>

    <footer class="border-t border-[var(--nv-store-line)] bg-[var(--nv-store-surface)] mt-12 py-8 text-sm text-[var(--nv-store-muted)]">
        <div class="nv-container flex flex-col sm:flex-row items-center justify-between gap-4">
            <p>© {{ date('Y') }} <span class="font-display font-semibold text-[var(--nv-store-text)]">NOVERA</span>. تمامی حقوق محفوظ است.</p>
            @if(isset($footerMenu) && $footerMenu->items->isNotEmpty())
                <div class="flex flex-wrap items-center gap-4">
                    @foreach($footerMenu->items as $item)
                        <a href="{{ $item->url }}" target="{{ $item->target }}" class="inline-flex items-center min-h-[44px] hover:text-[var(--nv-store-primary)] transition-colors">
                            {{ $item->label }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </footer>
</body>
</html>
