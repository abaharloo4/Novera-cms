<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'حساب کاربری — نوورا CMS')</title>
    <link rel="stylesheet" href="{{ asset('fonts/estedad/index.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/space-grotesk/index.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/ibm-plex-mono/index.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[var(--nv-bg)] text-[var(--nv-text)] antialiased flex flex-col">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:start-3 focus:z-50 focus:rounded-md focus:bg-[var(--nv-violet)] focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        پرش به محتوای اصلی
    </a>

    <header
        class="sticky top-0 z-40 border-b border-[var(--nv-border)] bg-[var(--nv-surface)]/95 backdrop-blur-sm"
        x-data="noveraMobileMenu"
        @keydown.escape.window="close"
    >
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-6">
                <a href="{{ route('novera.home') }}" class="inline-flex items-center min-h-[44px] rounded-md">
                    <x-novera-logo :size="28" subtitle="هسته مدیریت محتوا" />
                </a>
                <nav aria-label="ناوبری حساب کاربری" class="hidden sm:flex items-center gap-1 text-sm font-medium text-[var(--nv-muted)]">
                    <a href="{{ route('novera.home') }}" class="px-3 py-2 rounded-md hover:text-[var(--nv-text)] hover:bg-[var(--nv-surface-alt)] transition-colors">صفحه اصلی</a>
                    <a href="{{ route('novera.blog') }}" class="px-3 py-2 rounded-md hover:text-[var(--nv-text)] hover:bg-[var(--nv-surface-alt)] transition-colors">وبلاگ</a>
                </nav>
            </div>

            <div class="flex items-center gap-2 text-sm">
                <button
                    type="button"
                    x-data="noveraTheme"
                    @click="toggle"
                    x-text="label"
                    class="hidden sm:inline-flex items-center justify-center min-h-[44px] rounded-md border border-[var(--nv-border)] bg-[var(--nv-surface)] px-3.5 text-xs font-medium hover:bg-[var(--nv-surface-alt)] transition-colors"
                ></button>
                @auth('member')
                    <a href="{{ route('novera.account.index') }}" class="hidden sm:inline-flex items-center justify-center min-h-[44px] rounded-md bg-[var(--nv-violet)] text-white px-3.5 text-xs font-semibold hover:bg-[var(--nv-violet-hover)] transition-colors">حساب کاربری</a>
                    <form method="post" action="{{ route('novera.account.logout') }}" class="hidden sm:block">
                        @csrf
                        <button type="submit" class="inline-flex items-center justify-center min-h-[44px] rounded-md border border-[var(--nv-border)] px-3.5 text-xs font-medium hover:bg-[var(--nv-surface-alt)] transition-colors">خروج</button>
                    </form>
                @else
                    <a href="{{ route('novera.account.login') }}" class="hidden sm:inline-flex items-center justify-center min-h-[44px] rounded-md border border-[var(--nv-border)] px-3.5 text-xs font-medium hover:bg-[var(--nv-surface-alt)] transition-colors">ورود</a>
                    <a href="{{ route('novera.account.register') }}" class="hidden sm:inline-flex items-center justify-center min-h-[44px] rounded-md bg-[var(--nv-violet)] text-white px-3.5 text-xs font-semibold hover:bg-[var(--nv-violet-hover)] transition-colors">ثبت‌نام</a>
                @endauth

                <button
                    type="button"
                    @click="toggle"
                    :aria-expanded="open"
                    aria-controls="core-account-mobile-drawer"
                    aria-label="باز کردن منو"
                    class="sm:hidden inline-flex items-center gap-1.5 min-h-[44px] min-w-[44px] justify-center rounded-md border border-[var(--nv-border)] bg-[var(--nv-surface)] px-3 text-xs font-semibold"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="square" />
                    </svg>
                    <span>منو</span>
                </button>
            </div>
        </div>

        <div
            id="core-account-mobile-drawer"
            x-show="open"
            x-cloak
            class="sm:hidden border-t border-[var(--nv-border)] bg-[var(--nv-surface)] px-4 py-4 space-y-3"
        >
            <nav aria-label="ناوبری موبایل" class="flex flex-col gap-1 text-sm font-medium">
                <a href="{{ route('novera.home') }}" @click="close" class="flex items-center min-h-[44px] px-3 rounded-md hover:bg-[var(--nv-surface-alt)]">صفحه اصلی</a>
                <a href="{{ route('novera.blog') }}" @click="close" class="flex items-center min-h-[44px] px-3 rounded-md hover:bg-[var(--nv-surface-alt)]">وبلاگ</a>
            </nav>
            <div class="pt-3 border-t border-[var(--nv-border)] flex flex-col gap-2">
                <button
                    type="button"
                    x-data="noveraTheme"
                    @click="toggle"
                    x-text="label"
                    class="w-full min-h-[44px] rounded-md border border-[var(--nv-border)] px-3 text-xs font-medium text-start hover:bg-[var(--nv-surface-alt)]"
                ></button>
                @auth('member')
                    <a href="{{ route('novera.account.index') }}" class="flex items-center justify-center min-h-[44px] rounded-md bg-[var(--nv-violet)] text-white text-xs font-semibold">حساب کاربری</a>
                    <form method="post" action="{{ route('novera.account.logout') }}">
                        @csrf
                        <button type="submit" class="w-full min-h-[44px] rounded-md border border-[var(--nv-border)] text-xs font-medium">خروج</button>
                    </form>
                @else
                    <a href="{{ route('novera.account.login') }}" class="flex items-center justify-center min-h-[44px] rounded-md border border-[var(--nv-border)] text-xs font-medium">ورود</a>
                    <a href="{{ route('novera.account.register') }}" class="flex items-center justify-center min-h-[44px] rounded-md bg-[var(--nv-violet)] text-white text-xs font-semibold">ثبت‌نام</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" class="max-w-5xl w-full mx-auto px-4 sm:px-6 py-8 flex-1">
        @if(session('status'))
            <div role="status" class="mb-6 rounded-lg border border-[var(--nv-violet)]/35 bg-[var(--nv-violet)]/10 px-4 py-3 text-sm text-[var(--nv-text)]">
                {{ session('status') }}
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="border-t border-[var(--nv-border)] bg-[var(--nv-surface)] py-6 text-xs text-[var(--nv-muted)]">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 flex flex-wrap items-center justify-between gap-4">
            <p>© {{ date('Y') }} <span class="font-display font-semibold">NOVERA</span>. تمامی حقوق محفوظ است.</p>
            <a href="{{ route('novera.home') }}" class="inline-flex items-center min-h-[44px] hover:text-[var(--nv-violet)] transition-colors">بازگشت به سایت</a>
        </div>
    </footer>
</body>
</html>
