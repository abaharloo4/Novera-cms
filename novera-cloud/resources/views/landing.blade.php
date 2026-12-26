@extends('portal.layout')

@section('title', 'نوورا: سیستم مدیریت محتوا، صفحه‌ساز بصری و فروشگاه‌ساز ایرانی')

@section('content')
    <div class="space-y-20 sm:space-y-28 py-2">
        {{-- Architectural Swiss Hero --}}
        <section class="grid gap-8 lg:grid-cols-12 items-center border border-[var(--nv-border)] rounded-xl bg-[var(--nv-surface)] p-6 sm:p-10 lg:p-12">
            <div class="lg:col-span-7 space-y-6">
                <div class="font-mono text-xs tracking-widest uppercase text-[var(--nv-polar)]">
                    NOVERA ARCHITECTURE // PHP 8.3+ SHARED HOSTING READY
                </div>
                <h1 class="text-3xl sm:text-5xl font-extrabold leading-tight tracking-tight text-[var(--nv-text)]">
                    سایت و فروشگاه خود را با دقت <span class="text-[var(--nv-violet)]">معماری نوورا</span> بسازید
                </h1>
                <p class="text-base sm:text-lg text-[var(--nv-muted)] max-w-2xl leading-relaxed">
                    هسته اوپن‌سورس و سبک CMS، صفحه‌ساز بصری رایگان و پرو و فروشگاه‌ساز بومی با اتصال مستقیم به درگاه‌های شاپرک، بدون نیاز به Node.js روی هاست اشتراکی cPanel و DirectAdmin.
                </p>
                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="#pricing" class="inline-flex items-center justify-center min-h-[44px] rounded-lg bg-[var(--nv-violet)] text-white px-6 py-3 text-sm font-semibold hover:bg-[var(--nv-violet-hover)] transition-colors">
                        مشاهده پلن‌ها و خرید لایسنس
                    </a>
                    <a href="#comparison" class="inline-flex items-center justify-center min-h-[44px] rounded-lg border border-[var(--nv-border)] bg-[var(--nv-surface-alt)] text-[var(--nv-text)] px-6 py-3 text-sm font-semibold hover:border-[var(--nv-violet)] transition-colors">
                        مقایسه رایگان و پرو
                    </a>
                </div>
                <dl class="grid grid-cols-2 sm:grid-cols-3 gap-4 pt-4 border-t border-[var(--nv-border)] text-xs">
                    <div>
                        <dt class="text-[var(--nv-muted)]">محیط اجرا</dt>
                        <dd class="font-mono font-semibold text-[var(--nv-text)] mt-0.5">PHP 8.3+ / cPanel</dd>
                    </div>
                    <div>
                        <dt class="text-[var(--nv-muted)]">صفحه‌ساز بصری</dt>
                        <dd class="font-mono font-semibold text-[var(--nv-text)] mt-0.5">100-Step Undo/Redo</dd>
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <dt class="text-[var(--nv-muted)]">پرداخت بومی</dt>
                        <dd class="font-mono font-semibold text-[var(--nv-text)] mt-0.5">Shaparak / Zarinpal</dd>
                    </div>
                </dl>
            </div>

            {{-- Geometric Modular Centerpiece --}}
            <div class="lg:col-span-5 rounded-lg bg-[#111521] border border-[#252C3A] p-6 sm:p-8 text-[#F4F6FA] space-y-5">
                <div class="flex items-center justify-between text-xs font-mono text-[#8792A5]">
                    <span>MODULE MATRIX</span>
                    <span class="px-2 py-0.5 rounded bg-[#C7F36B] text-[#111521] font-semibold">CORE + PRO</span>
                </div>
                <svg viewBox="0 0 320 200" class="w-full h-auto" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <rect x="8" y="8" width="304" height="184" rx="4" stroke="#252C3A" stroke-width="1.5"/>
                    <line x1="112" y1="8" x2="112" y2="192" stroke="#252C3A" stroke-width="1"/>
                    <line x1="216" y1="8" x2="216" y2="192" stroke="#252C3A" stroke-width="1"/>
                    <line x1="8" y1="100" x2="312" y2="100" stroke="#252C3A" stroke-width="1"/>
                    <polygon points="36,156 36,44 62,44 98,116 98,44 124,44 124,156 98,156 62,84 62,156" fill="#6658E8"/>
                    <polygon points="62,44 98,116 98,84 74,44" fill="#C7F36B"/>
                    <rect x="148" y="36" width="136" height="44" rx="4" fill="#252C3A" stroke="#343E52"/>
                    <rect x="160" y="50" width="72" height="6" rx="2" fill="#78C9D4"/>
                    <rect x="160" y="64" width="44" height="4" rx="2" fill="#8792A5"/>
                    <rect x="148" y="116" width="64" height="48" rx="4" fill="#252C3A" stroke="#6658E8"/>
                    <rect x="220" y="116" width="64" height="48" rx="4" fill="#252C3A" stroke="#343E52"/>
                    <circle cx="268" cy="140" r="10" fill="#C7F36B"/>
                </svg>
                <div class="grid grid-cols-3 gap-2 text-[11px] font-mono text-[#D5DCE6]">
                    <div class="rounded bg-[#252C3A] px-2.5 py-2 text-center">01 CORE</div>
                    <div class="rounded bg-[#252C3A] px-2.5 py-2 text-center">02 BUILDER</div>
                    <div class="rounded bg-[#252C3A] px-2.5 py-2 text-center">03 COMMERCE</div>
                </div>
            </div>
        </section>

        {{-- Ecosystem (Asymmetric Layout) --}}
        <section id="features" class="space-y-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-[var(--nv-border)] pb-5">
                <div class="space-y-1.5">
                    <div class="font-mono text-xs text-[var(--nv-violet)]">01 // ECOSYSTEM</div>
                    <h2 class="text-2xl sm:text-3xl font-bold">اکوسیستم یکپارچه نوورا</h2>
                </div>
                <p class="text-sm text-[var(--nv-muted)] max-w-md">
                    هسته رایگان را نصب کنید و هر زمان نیاز داشتید افزونه‌های تجاری را با یک کلیک فعال نمایید.
                </p>
            </div>

            <div class="grid gap-6 lg:grid-cols-12">
                <article class="lg:col-span-6 nv-spatial-card rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-6 sm:p-8 flex flex-col justify-between gap-6">
                    <div class="space-y-3">
                        <span class="inline-block font-mono text-xs px-2.5 py-1 rounded bg-[#C7F36B] text-[#111521] font-semibold">رایگان و اوپن‌سورس</span>
                        <h3 class="text-xl font-bold">هسته CMS نوورا</h3>
                        <p class="text-sm text-[var(--nv-muted)] leading-relaxed">
                            پنل مدیریت فارسی با تایپوگرافی استاندارد، انواع محتوای سفارشی (CPT)، فیلدهای سفارشی، منوساز، سئو، ریدایرکت ۳۰۱ و امنیت CSP سخت‌گیرانه.
                        </p>
                    </div>
                    <div class="font-mono text-xs text-[var(--nv-polar)] border-t border-[var(--nv-border)] pt-4">
                        CPT / TAXONOMY / SEO / CSP NONCE
                    </div>
                </article>

                <div class="lg:col-span-6 grid gap-6">
                    <article class="nv-spatial-card rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-6 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-lg font-bold">صفحه‌ساز بصری نوورا</h3>
                            <span class="font-mono text-[11px] text-[var(--nv-violet)]">FREEMIUM</span>
                        </div>
                        <p class="text-sm text-[var(--nv-muted)] leading-relaxed">
                            ویرایشگر زنده با بوم ایزوله، کشیدن و رها کردن، ویرایش متن درجا، تنظیمات ریسپانسیو دسکتاپ/تبلت/موبایل، حالت هاور و ۱۰۰ مرحله بازگردانی (Undo/Redo).
                        </p>
                    </article>

                    <article class="nv-spatial-card rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-6 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-lg font-bold">فروشگاه‌ساز نوورا (Commerce)</h3>
                            <span class="font-mono text-[11px] text-[var(--nv-polar)]">PRO ADDON</span>
                        </div>
                        <p class="text-sm text-[var(--nv-muted)] leading-relaxed">
                            مدیریت محصولات ساده و متغیر، انبارداری، کد تخفیف، سبد خرید، اتصال آماده به زرین‌پال و شاپرک، صدور فاکتور و ویجت‌های فروشگاهی در صفحه‌ساز.
                        </p>
                    </article>
                </div>
            </div>
        </section>

        {{-- Architecture & Engineering --}}
        <section class="space-y-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-[var(--nv-border)] pb-5">
                <div class="space-y-1.5">
                    <div class="font-mono text-xs text-[var(--nv-violet)]">02 // ARCHITECTURE</div>
                    <h2 class="text-2xl sm:text-3xl font-bold">معماری مهندسی‌شده برای میزبانی واقعی</h2>
                </div>
                <p class="text-sm text-[var(--nv-muted)] max-w-md">
                    هر لایه نوورا برای سرعت اجرا، امنیت بدون مصالحه و کارکرد بی‌نقص روی هاست‌های اشتراکی ایران طراحی شده است.
                </p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-5 space-y-2.5">
                    <div class="font-mono text-xs text-[var(--nv-polar)]">01 / SHARED HOST</div>
                    <h3 class="font-bold text-base">بدون نیاز به Node.js</h3>
                    <p class="text-xs sm:text-sm text-[var(--nv-muted)] leading-relaxed">
                        تمامی دارایی‌های CSS و JS از پیش کامپایل می‌شوند تا پروژه تنها با PHP 8.3 و پایگاه داده MySQL یا PostgreSQL اجرا شود.
                    </p>
                </div>
                <div class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-5 space-y-2.5">
                    <div class="font-mono text-xs text-[var(--nv-polar)]">02 / SECURITY</div>
                    <h3 class="font-bold text-base">هدرهای CSP و Nonce</h3>
                    <p class="text-xs sm:text-sm text-[var(--nv-muted)] leading-relaxed">
                        تولید خودکار Nonce برای اسکریپت‌ها و استایل‌های مجاز، جداسازی کامل بوم صفحه‌ساز و محافظت در برابر تزریق کد.
                    </p>
                </div>
                <div class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-5 space-y-2.5">
                    <div class="font-mono text-xs text-[var(--nv-polar)]">03 / CRYPTOGRAPHY</div>
                    <h3 class="font-bold text-base">لایسنس امضاشده Ed25519</h3>
                    <p class="text-xs sm:text-sm text-[var(--nv-muted)] leading-relaxed">
                        اعتبارسنجی امن کلید لایسنس با امضای دیجیتال، امکان انتقال دامنه از پرتال و پشتیبانی از بازه Grace Period.
                    </p>
                </div>
                <div class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-5 space-y-2.5">
                    <div class="font-mono text-xs text-[var(--nv-polar)]">04 / TYPOGRAPHY</div>
                    <h3 class="font-bold text-base">استاندارد کامل RTL</h3>
                    <p class="text-xs sm:text-sm text-[var(--nv-muted)] leading-relaxed">
                        فونت‌های لوکال Estedad و IBM Plex Mono بدون وابستگی به CDN خارجی، با فاصله‌گذاری و سلسله‌مراتب دقیق فارسی.
                    </p>
                </div>
            </div>
        </section>

        {{-- Free vs Pro Comparison --}}
        <section id="comparison" class="space-y-6">
            <div class="space-y-1.5">
                <div class="font-mono text-xs text-[var(--nv-violet)]">03 // MATRIX</div>
                <h2 class="text-2xl sm:text-3xl font-bold">تفاوت صفحه‌ساز رایگان و نسخه پرو</h2>
                <p class="text-sm text-[var(--nv-muted)]">نسخه رایگان برای شروع سریع کافی است؛ نسخه پرو برای طراحی حرفه‌ای و تبدیل بازدیدکننده به مشتری.</p>
            </div>
            <div class="overflow-x-auto rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)]">
                <table class="w-full text-sm text-start">
                    <thead class="bg-[var(--nv-surface-alt)] text-[var(--nv-text)] border-b border-[var(--nv-border)]">
                        <tr>
                            <th class="px-5 py-4 text-start font-semibold">امکانات</th>
                            <th class="px-5 py-4 text-center font-semibold">نسخه رایگان</th>
                            <th class="px-5 py-4 text-center font-semibold text-[var(--nv-violet)]">نسخه پرو (Pro)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--nv-border)]">
                        <tr>
                            <td class="px-5 py-3.5">بلوک‌های پایه (بخش، کانتینر، تیتر، متن، تصویر، دکمه، ویدئو، آیکون، لیست)</td>
                            <td class="px-5 py-3.5 text-center font-mono text-xs">۱۱ بلوک</td>
                            <td class="px-5 py-3.5 text-center font-mono text-xs">۱۱ بلوک</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3.5">بلوک‌های پیشرفته (اسلایدر، فرم‌ساز، جدول تعرفه، گالری، آکاردئون، تب، نقشه، تایمر، نماد اعتماد)</td>
                            <td class="px-5 py-3.5 text-center text-[var(--nv-muted)]">ندارد</td>
                            <td class="px-5 py-3.5 text-center font-semibold text-[var(--nv-violet)]">۱۵ بلوک پیشرفته</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3.5">برچسب‌های پویا (اتصال به عنوان نوشته، کاربر، اطلاعات سایت)</td>
                            <td class="px-5 py-3.5 text-center text-[var(--nv-muted)]">ندارد</td>
                            <td class="px-5 py-3.5 text-center font-semibold text-[var(--nv-violet)]">دارد</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3.5">شروط نمایش (دستگاه، وضعیت ورود کاربر)</td>
                            <td class="px-5 py-3.5 text-center text-[var(--nv-muted)]">ندارد</td>
                            <td class="px-5 py-3.5 text-center font-semibold text-[var(--nv-violet)]">دارد</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3.5">قالب‌ساز سراسری (Theme Builder برای هدر، فوتر، صفحه تکی و آرشیو)</td>
                            <td class="px-5 py-3.5 text-center text-[var(--nv-muted)]">ندارد</td>
                            <td class="px-5 py-3.5 text-center font-semibold text-[var(--nv-violet)]">دارد</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3.5">حالت امن مشتری (قفل کردن چیدمان برای تحویل به کارفرما)</td>
                            <td class="px-5 py-3.5 text-center text-[var(--nv-muted)]">ندارد</td>
                            <td class="px-5 py-3.5 text-center font-semibold text-[var(--nv-violet)]">دارد</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Pricing --}}
        <section id="pricing" class="space-y-8">
            <div class="space-y-1.5">
                <div class="font-mono text-xs text-[var(--nv-violet)]">04 // LICENSING</div>
                <h2 class="text-2xl sm:text-3xl font-bold">تعرفه‌ها و خرید آنی لایسنس</h2>
                <p class="text-sm text-[var(--nv-muted)]">بلافاصله پس از پرداخت، کلید لایسنس و لینک دانلود فایل ZIP افزونه در اختیار شما قرار می‌گیرد.</p>
            </div>
            <div class="grid gap-6 md:grid-cols-3">
                @foreach($plans as $plan)
                    <div class="nv-spatial-card rounded-xl border p-6 flex flex-col justify-between gap-6 {{ $plan['highlighted'] ? 'border-[var(--nv-violet)] bg-[#111521] text-[#F4F6FA]' : 'border-[var(--nv-border)] bg-[var(--nv-surface)]' }}">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-lg font-bold">{{ $plan['name'] }}</h3>
                                @if($plan['highlighted'])
                                    <span class="rounded bg-[#C7F36B] text-[#111521] px-2.5 py-0.5 text-xs font-semibold">انتخاب منتخب</span>
                                @endif
                            </div>
                            <p class="text-xs {{ $plan['highlighted'] ? 'text-[#9BA6B8]' : 'text-[var(--nv-muted)]' }}">{{ $plan['tagline'] }}</p>
                            <div class="text-2xl font-extrabold {{ $plan['highlighted'] ? 'text-[#C7F36B]' : 'text-[var(--nv-violet)]' }}">{{ $plan['price_label'] }}</div>
                            <ul class="space-y-2 text-sm {{ $plan['highlighted'] ? 'text-[#D5DCE6]' : 'text-[var(--nv-text)]' }}">
                                @foreach($plan['features'] as $feature)
                                    <li class="flex items-start gap-2">
                                        <span class="font-mono font-bold {{ $plan['highlighted'] ? 'text-[#C7F36B]' : 'text-[var(--nv-violet)]' }}">+</span>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <a
                            href="{{ route('checkout.show', $plan['slug']) }}"
                            class="inline-flex items-center justify-center min-h-[44px] rounded-lg py-2.5 px-4 text-sm font-semibold transition-colors {{ $plan['highlighted'] ? 'bg-[#6658E8] text-white hover:bg-[#5345D6]' : 'border border-[var(--nv-border)] hover:border-[var(--nv-violet)] hover:bg-[var(--nv-surface-alt)]' }}"
                        >
                            خرید و دریافت آنی لایسنس
                        </a>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Deployment Workflow --}}
        <section class="rounded-xl border border-[var(--nv-border)] bg-[#111521] text-[#F4F6FA] p-6 sm:p-10 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 border-b border-[#252C3A] pb-5">
                <div class="space-y-1">
                    <div class="font-mono text-xs text-[#C7F36B]">05 // DEPLOYMENT</div>
                    <h2 class="text-2xl font-bold">مسیر راه‌اندازی و فعال‌سازی</h2>
                </div>
                <p class="text-xs sm:text-sm text-[#9BA6B8]">از نصب هسته تا فعال‌سازی افزونه‌های تجاری در چند دقیقه.</p>
            </div>
            <div class="grid gap-6 md:grid-cols-3">
                <div class="rounded-lg bg-[#252C3A] border border-[#343E52] p-5 space-y-2">
                    <div class="font-mono text-xs text-[#78C9D4]">STEP 01</div>
                    <h3 class="font-bold text-base">نصب هسته روی هاست</h3>
                    <p class="text-xs sm:text-sm text-[#D5DCE6] leading-relaxed">
                        فایل‌های هسته نوورا را بارگذاری کرده و با نصب‌کننده تحت وب، دیتابیس و حساب مدیر را پیکربندی کنید.
                    </p>
                </div>
                <div class="rounded-lg bg-[#252C3A] border border-[#343E52] p-5 space-y-2">
                    <div class="font-mono text-xs text-[#78C9D4]">STEP 02</div>
                    <h3 class="font-bold text-base">دریافت بسته و کلید لایسنس</h3>
                    <p class="text-xs sm:text-sm text-[#D5DCE6] leading-relaxed">
                        بلافاصله پس از خرید در پرتال مشتریان، فایل ZIP افزونه و کلید لایسنس اختصاصی دامنه شما صادر می‌شود.
                    </p>
                </div>
                <div class="rounded-lg bg-[#252C3A] border border-[#343E52] p-5 space-y-2">
                    <div class="font-mono text-xs text-[#78C9D4]">STEP 03</div>
                    <h3 class="font-bold text-base">بارگذاری و شروع طراحی</h3>
                    <p class="text-xs sm:text-sm text-[#D5DCE6] leading-relaxed">
                        بسته را در بخش افزونه‌های پنل CMS نصب کنید، کلید را ثبت نمایید و از تمامی بلوک‌های پرو و فروشگاهی استفاده کنید.
                    </p>
                </div>
            </div>
        </section>

        {{-- FAQ --}}
        <section id="faq" class="grid gap-8 lg:grid-cols-12 items-start">
            <div class="lg:col-span-4 space-y-2">
                <div class="font-mono text-xs text-[var(--nv-violet)]">06 // FAQ</div>
                <h2 class="text-2xl font-bold">سوالات متداول</h2>
                <p class="text-sm text-[var(--nv-muted)]">پاسخ به پرسش‌های فنی درباره نصب، میزبانی، پرداخت و مدیریت لایسنس.</p>
            </div>
            <div class="lg:col-span-8 space-y-3">
                <details class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-4 sm:p-5" open>
                    <summary class="font-semibold cursor-pointer min-h-[44px] flex items-center">آیا نوورا روی هاست اشتراکی سی‌پنل اجرا می‌شود؟</summary>
                    <p class="mt-2 text-sm text-[var(--nv-muted)] leading-relaxed">
                        بله. تمام خروجی‌های فرانت‌اند و افزونه‌ها به‌صورت بسته‌های آماده PHP و JS کامپایل می‌شوند و بدون نیاز به Node.js روی هاست اشتراکی (PHP 8.3+) اجرا می‌گردند.
                    </p>
                </details>
                <details class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-4 sm:p-5">
                    <summary class="font-semibold cursor-pointer min-h-[44px] flex items-center">نحوه فعال‌سازی لایسنس بعد از خرید چگونه است؟</summary>
                    <p class="mt-2 text-sm text-[var(--nv-muted)] leading-relaxed">
                        پس از خرید، فایل ZIP افزونه را از پرتال مشتریان دانلود کرده و در بخش «افزونه‌ها» در پنل CMS خود آپلود و کلید لایسنس را وارد می‌کنید.
                    </p>
                </details>
                <details class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-4 sm:p-5">
                    <summary class="font-semibold cursor-pointer min-h-[44px] flex items-center">آیا امکان انتقال لایسنس به دامنه جدید وجود دارد؟</summary>
                    <p class="mt-2 text-sm text-[var(--nv-muted)] leading-relaxed">
                        بله. در هر زمان می‌توانید از طریق پرتال مشتریان دامنه قبلی را آزاد کرده و لایسنس را روی دامنه جدید فعال کنید.
                    </p>
                </details>
                <details class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-4 sm:p-5">
                    <summary class="font-semibold cursor-pointer min-h-[44px] flex items-center">حالت امن مشتری (Client Safe Mode) در نسخه پرو چیست؟</summary>
                    <p class="mt-2 text-sm text-[var(--nv-muted)] leading-relaxed">
                        با فعال کردن حالت امن مشتری، ساختار ستون‌ها و تنظیمات حساس چیدمان قفل می‌شوند تا کارفرما بتواند بدون به‌هم ریختن طراحی، متن‌ها و تصاویر را ویرایش کند.
                    </p>
                </details>
                <details class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-4 sm:p-5">
                    <summary class="font-semibold cursor-pointer min-h-[44px] flex items-center">درگاه‌های پرداخت پشتیبانی‌شده در فروشگاه‌ساز کدامند؟</summary>
                    <p class="mt-2 text-sm text-[var(--nv-muted)] leading-relaxed">
                        فروشگاه‌ساز نوورا به‌صورت پیش‌فرض از درگاه زرین‌پال و ساختار استاندارد شاپرک پشتیبانی می‌کند و امکان افزودن درگاه‌های بانکی دیگر از طریق سیستم افزونه‌ها فراهم است.
                    </p>
                </details>
            </div>
        </section>
    </div>
@endsection
