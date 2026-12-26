<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'نوورا کلود — مدیریت لایسنس، صفحه‌ساز و فروشگاه‌ساز بومی')</title>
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
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-7">
                <a href="{{ route('landing') }}" class="inline-flex items-center min-h-[44px] rounded-md">
                    <x-novera-logo :size="28" subtitle="کلود و لایسنس" />
                </a>
                <nav aria-label="ناوبری اصلی" class="hidden md:flex items-center gap-1 text-sm font-medium text-[var(--nv-muted)]">
                    <a href="{{ route('landing') }}#features" class="px-3 py-2 rounded-md hover:text-[var(--nv-text)] hover:bg-[var(--nv-surface-alt)] transition-colors">امکانات</a>
                    <a href="{{ route('landing') }}#comparison" class="px-3 py-2 rounded-md hover:text-[var(--nv-text)] hover:bg-[var(--nv-surface-alt)] transition-colors">مقایسه نسخه‌ها</a>
                    <a href="{{ route('landing') }}#pricing" class="px-3 py-2 rounded-md hover:text-[var(--nv-text)] hover:bg-[var(--nv-surface-alt)] transition-colors">تعرفه‌ها</a>
                    <a href="{{ route('landing') }}#faq" class="px-3 py-2 rounded-md hover:text-[var(--nv-text)] hover:bg-[var(--nv-surface-alt)] transition-colors">پرسش‌های متداول</a>
                </nav>
            </div>

            <div class="flex items-center gap-2 text-sm">
                <button
                    type="button"
                    x-data="noveraTheme"
                    @click="toggle"
                    x-text="label"
                    class="hidden sm:inline-flex items-center justify-center min-h-[44px] rounded-md border border-[var(--nv-border)] bg-[var(--nv-surface)] px-3.5 text-xs font-medium text-[var(--nv-text)] hover:bg-[var(--nv-surface-alt)] transition-colors"
                ></button>

                <a href="{{ route('portal.index') }}" class="hidden sm:inline-flex items-center justify-center min-h-[44px] rounded-md bg-[var(--nv-violet)] text-white px-4 text-xs font-semibold hover:bg-[var(--nv-violet-hover)] transition-colors">
                    پرتال مشتریان
                </a>

                @guest
                    <a href="{{ route('portal.register.show') }}" class="hidden md:inline-flex items-center justify-center min-h-[44px] rounded-md border border-[var(--nv-border)] px-3.5 text-xs font-medium text-[var(--nv-text)] hover:bg-[var(--nv-surface-alt)] transition-colors">
                        ثبت‌نام
                    </a>
                @endguest
                @auth
                    <form method="post" action="{{ route('portal.logout') }}" class="hidden md:block">
                        @csrf
                        <button type="submit" class="inline-flex items-center justify-center min-h-[44px] rounded-md border border-[var(--nv-border)] px-3.5 text-xs font-medium text-[var(--nv-text)] hover:bg-[var(--nv-surface-alt)] transition-colors">خروج</button>
                    </form>
                @endauth

                <button
                    type="button"
                    @click="toggle"
                    :aria-expanded="open"
                    aria-controls="cloud-mobile-drawer"
                    aria-label="باز کردن منوی ناوبری"
                    class="md:hidden inline-flex items-center gap-1.5 min-h-[44px] min-w-[44px] justify-center rounded-md border border-[var(--nv-border)] bg-[var(--nv-surface)] px-3 text-xs font-semibold text-[var(--nv-text)]"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="square" />
                    </svg>
                    <span>منو</span>
                </button>
            </div>
        </div>

        <div
            id="cloud-mobile-drawer"
            x-show="open"
            x-cloak
            class="md:hidden border-t border-[var(--nv-border)] bg-[var(--nv-surface)] px-4 py-4 space-y-3"
        >
            <nav aria-label="ناوبری موبایل" class="flex flex-col gap-1 text-sm font-medium">
                <a href="{{ route('landing') }}#features" @click="close" class="flex items-center min-h-[44px] px-3 rounded-md hover:bg-[var(--nv-surface-alt)]">امکانات اکوسیستم</a>
                <a href="{{ route('landing') }}#comparison" @click="close" class="flex items-center min-h-[44px] px-3 rounded-md hover:bg-[var(--nv-surface-alt)]">مقایسه رایگان و پرو</a>
                <a href="{{ route('landing') }}#pricing" @click="close" class="flex items-center min-h-[44px] px-3 rounded-md hover:bg-[var(--nv-surface-alt)]">تعرفه‌ها و خرید لایسنس</a>
                <a href="{{ route('landing') }}#faq" @click="close" class="flex items-center min-h-[44px] px-3 rounded-md hover:bg-[var(--nv-surface-alt)]">پرسش‌های متداول</a>
            </nav>
            <div class="pt-3 border-t border-[var(--nv-border)] flex flex-col gap-2">
                <button
                    type="button"
                    x-data="noveraTheme"
                    @click="toggle"
                    x-text="label"
                    class="w-full min-h-[44px] rounded-md border border-[var(--nv-border)] px-3 text-xs font-medium text-start hover:bg-[var(--nv-surface-alt)]"
                ></button>
                <a href="{{ route('portal.index') }}" class="flex items-center justify-center min-h-[44px] rounded-md bg-[var(--nv-violet)] text-white text-xs font-semibold">
                    پرتال مشتریان
                </a>
                @guest
                    <a href="{{ route('portal.register.show') }}" class="flex items-center justify-center min-h-[44px] rounded-md border border-[var(--nv-border)] text-xs font-medium">
                        ثبت‌نام حساب جدید
                    </a>
                @endguest
                @auth
                    <form method="post" action="{{ route('portal.logout') }}">
                        @csrf
                        <button type="submit" class="w-full min-h-[44px] rounded-md border border-[var(--nv-border)] text-xs font-medium">خروج از حساب</button>
                    </form>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" class="max-w-6xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-10 flex-1">
        @if(session('status'))
            <div role="status" class="mb-6 rounded-lg border border-[var(--nv-violet)]/35 bg-[var(--nv-violet)]/10 px-4 py-3 text-sm text-[var(--nv-text)]">
                {{ session('status') }}
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="border-t border-[var(--nv-border)] bg-[var(--nv-surface)] py-8 text-xs text-[var(--nv-muted)]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <x-novera-logo :size="20" :show-wordmark="false" />
                <p>© {{ date('Y') }} <span class="font-display font-semibold">NOVERA</span>. پلتفرم بومی مدیریت محتوا، صفحه‌ساز و فروشگاه‌ساز.</p>
            </div>
            <div class="flex items-center gap-5">
                <a href="{{ route('portal.index') }}" class="inline-flex items-center min-h-[44px] hover:text-[var(--nv-violet)] transition-colors">پرتال لایسنس‌ها</a>
                <a href="/admin" class="inline-flex items-center min-h-[44px] hover:text-[var(--nv-violet)] transition-colors">پنل مدیریت کلود</a>
            </div>
        </div>
    </footer>
</body>
</html>
