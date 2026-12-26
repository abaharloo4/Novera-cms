<!DOCTYPE html>
<html lang="{{ $page->locale }}" dir="{{ $page->direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page->title }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/estedad/index.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/space-grotesk/index.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/ibm-plex-mono/index.css') }}">
    @if($page->metaDescription)
        <meta name="description" content="{{ $page->metaDescription }}">
    @endif
    @foreach($page->hreflangs as $lang => $url)
        <link rel="alternate" hreflang="{{ $lang }}" href="{{ $url }}">
    @endforeach
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style nonce="{{ $cspNonce ?? '' }}">
        {!! $themeTokensCss ?? '' !!}
        body {
            margin: 0;
            background: var(--nv-color-bg, var(--nv-bg));
            color: var(--nv-color-text, var(--nv-text));
            font-family: 'Estedad', 'Space Grotesk', system-ui, sans-serif;
            line-height: 1.75;
        }
        .nv-container {
            max-inline-size: var(--nv-space-container, 75rem);
            margin-inline: auto;
            padding-inline: 1.25rem;
        }
        {!! $page->compiledCss !!}
    </style>
</head>
<body class="min-h-screen flex flex-col antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:start-3 focus:z-50 focus:rounded-md focus:bg-[var(--nv-violet)] focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        پرش به محتوای اصلی
    </a>

    <header class="border-b border-[var(--nv-border)] bg-[var(--nv-surface)]/95 backdrop-blur-sm sticky top-0 z-40" x-data="noveraMobileMenu" @keydown.escape.window="close">
        <div class="nv-container flex items-center justify-between h-16 gap-4">
            <div class="flex items-center gap-6">
                <a href="/" class="inline-flex items-center min-h-[44px] rounded-md">
                    <x-novera-logo :size="28" />
                </a>
                <nav aria-label="منوی اصلی" class="hidden md:flex items-center gap-1 text-sm font-medium text-[var(--nv-muted)]">
                    @if(isset($headerMenu) && $headerMenu->items->isNotEmpty())
                        @foreach($headerMenu->items as $item)
                            <a href="{{ $item->url }}" target="{{ $item->target }}" class="px-3 py-2 rounded-md hover:text-[var(--nv-text)] hover:bg-[var(--nv-surface-alt)] transition-colors">
                                {{ $item->label }}
                            </a>
                        @endforeach
                    @else
                        <a href="/" class="px-3 py-2 rounded-md hover:text-[var(--nv-text)] hover:bg-[var(--nv-surface-alt)] transition-colors">خانه</a>
                        <a href="/blog" class="px-3 py-2 rounded-md hover:text-[var(--nv-text)] hover:bg-[var(--nv-surface-alt)] transition-colors">وبلاگ</a>
                        <a href="/search" class="px-3 py-2 rounded-md hover:text-[var(--nv-text)] hover:bg-[var(--nv-surface-alt)] transition-colors">جستجو</a>
                    @endif
                </nav>
            </div>

            <div class="flex items-center gap-2">
                <div class="relative hidden sm:block" x-data="noveraSearchBox" @click.outside="close">
                    <form action="/search" method="get" class="flex items-center">
                        <label for="nv-header-search" class="sr-only">جستجو در سایت</label>
                        <input
                            id="nv-header-search"
                            type="search"
                            name="q"
                            x-model="query"
                            @input.debounce.300ms="fetchResults"
                            placeholder="جستجو..."
                            class="w-44 lg:w-56 min-h-[40px] rounded-md border border-[var(--nv-border)] bg-[var(--nv-bg)] px-3 py-1.5 text-sm"
                        >
                    </form>
                    <div x-show="open" x-cloak class="absolute end-0 mt-1 w-64 rounded-lg border border-[var(--nv-border)] bg-[var(--nv-surface)] shadow-lg z-50 p-2">
                        <template x-for="item in results" :key="item.url">
                            <a :href="item.url" class="flex items-center min-h-[40px] px-3 py-2 text-sm rounded hover:bg-[var(--nv-surface-alt)]" x-text="item.title"></a>
                        </template>
                    </div>
                </div>

                <button
                    type="button"
                    x-data="noveraTheme"
                    @click="toggle"
                    x-text="label"
                    class="hidden sm:inline-flex items-center justify-center min-h-[44px] rounded-md border border-[var(--nv-border)] bg-[var(--nv-surface)] px-3 text-xs font-medium hover:bg-[var(--nv-surface-alt)] transition-colors"
                ></button>

                @auth('member')
                    <a href="{{ route('novera.account.index') }}" class="hidden sm:inline-flex items-center justify-center min-h-[44px] rounded-md bg-[var(--nv-violet)] text-white px-3.5 text-xs font-semibold hover:bg-[var(--nv-violet-hover)] transition-colors">
                        حساب کاربری
                    </a>
                @else
                    <a href="{{ route('novera.account.login') }}" class="hidden sm:inline-flex items-center justify-center min-h-[44px] rounded-md border border-[var(--nv-border)] px-3.5 text-xs font-medium hover:bg-[var(--nv-surface-alt)] transition-colors">
                        ورود / ثبت‌نام
                    </a>
                @endauth

                <button
                    type="button"
                    @click="toggle"
                    :aria-expanded="open"
                    aria-controls="theme-mobile-nav"
                    aria-label="باز کردن منو"
                    class="md:hidden inline-flex items-center gap-1.5 min-h-[44px] min-w-[44px] justify-center rounded-md border border-[var(--nv-border)] bg-[var(--nv-surface)] px-3 text-xs font-semibold"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="square" />
                    </svg>
                    <span>منو</span>
                </button>
            </div>
        </div>

        <nav id="theme-mobile-nav" x-show="open" x-cloak aria-label="منوی موبایل" class="md:hidden border-t border-[var(--nv-border)] bg-[var(--nv-surface)] px-5 py-4 flex flex-col gap-1 text-sm">
            @if(isset($headerMenu) && $headerMenu->items->isNotEmpty())
                @foreach($headerMenu->items as $item)
                    <a href="{{ $item->url }}" target="{{ $item->target }}" @click="close" class="flex items-center min-h-[44px] px-3 rounded-md hover:bg-[var(--nv-surface-alt)]">{{ $item->label }}</a>
                @endforeach
            @else
                <a href="/" @click="close" class="flex items-center min-h-[44px] px-3 rounded-md hover:bg-[var(--nv-surface-alt)]">خانه</a>
                <a href="/blog" @click="close" class="flex items-center min-h-[44px] px-3 rounded-md hover:bg-[var(--nv-surface-alt)]">وبلاگ</a>
                <a href="/search" @click="close" class="flex items-center min-h-[44px] px-3 rounded-md hover:bg-[var(--nv-surface-alt)]">جستجو</a>
            @endif
            <div class="pt-3 mt-2 border-t border-[var(--nv-border)] flex flex-col gap-2">
                <button
                    type="button"
                    x-data="noveraTheme"
                    @click="toggle"
                    x-text="label"
                    class="w-full min-h-[44px] rounded-md border border-[var(--nv-border)] px-3 text-xs font-medium text-start hover:bg-[var(--nv-surface-alt)]"
                ></button>
                @auth('member')
                    <a href="{{ route('novera.account.index') }}" @click="close" class="flex items-center justify-center min-h-[44px] rounded-md bg-[var(--nv-violet)] text-white text-xs font-semibold">حساب کاربری</a>
                @else
                    <a href="{{ route('novera.account.login') }}" @click="close" class="flex items-center justify-center min-h-[44px] rounded-md border border-[var(--nv-border)] text-xs font-medium">ورود / ثبت‌نام</a>
                @endauth
            </div>
        </nav>
    </header>

    <main id="main-content" class="nv-container flex-1 py-8">
        @hasSection('content')
            @yield('content')
        @else
            {!! $page->compiledHtml !!}
        @endif
    </main>

    <footer class="border-t border-[var(--nv-border)] bg-[var(--nv-surface)] mt-12 py-8 text-sm text-[var(--nv-muted)]">
        <div class="nv-container flex flex-col sm:flex-row items-center justify-between gap-4">
            <p>© {{ date('Y') }} <span class="font-display font-semibold">NOVERA</span>. تمامی حقوق محفوظ است.</p>
            @if(isset($footerMenu) && $footerMenu->items->isNotEmpty())
                <div class="flex flex-wrap items-center gap-4">
                    @foreach($footerMenu->items as $item)
                        <a href="{{ $item->url }}" target="{{ $item->target }}" class="inline-flex items-center min-h-[44px] hover:text-[var(--nv-violet)] transition-colors">
                            {{ $item->label }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </footer>
</body>
</html>
