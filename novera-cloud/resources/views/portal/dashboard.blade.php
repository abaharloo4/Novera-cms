@extends('portal.layout')

@section('title', 'پرتال مشتریان — نوورا کلود')

@section('content')
    <div class="space-y-6" x-data="portalFilter">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[var(--nv-border)] pb-5">
            <div>
                <h1 class="text-2xl font-bold">لایسنس‌ها و دانلودهای من</h1>
                <p class="text-sm font-mono text-[var(--nv-muted)] mt-1" dir="ltr">{{ $user->email }}</p>
            </div>
            <div class="inline-flex gap-1.5 bg-[var(--nv-surface-alt)] border border-[var(--nv-border)] p-1 rounded-lg text-sm" role="tablist" aria-label="بخش‌های پرتال">
                <button
                    type="button"
                    role="tab"
                    @click="showLicenses"
                    :class="isLicenses ? 'bg-[var(--nv-violet)] text-white' : 'text-[var(--nv-text)] hover:bg-[var(--nv-surface)]'"
                    class="min-h-[44px] px-4 py-2 rounded-md font-medium transition-colors"
                >
                    لایسنس‌ها و دامنه‌ها
                </button>
                <button
                    type="button"
                    role="tab"
                    @click="showDownloads"
                    :class="isDownloads ? 'bg-[var(--nv-violet)] text-white' : 'text-[var(--nv-text)] hover:bg-[var(--nv-surface)]'"
                    class="min-h-[44px] px-4 py-2 rounded-md font-medium transition-colors"
                >
                    دانلود نسخه‌ها
                </button>
            </div>
        </div>

        <div x-show="isLicenses" class="space-y-4">
            @forelse($licenses as $license)
                <div class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="font-mono text-sm font-semibold text-[var(--nv-text)]" dir="ltr">{{ $license->license_key_prefix }}••••••••</div>
                            <div class="text-xs text-[var(--nv-muted)]">
                                محصولات: {{ implode('، ', $license->entitlements_json) }} | سقف دامنه: {{ $license->seat_limit }}
                            </div>
                        </div>
                        <span class="rounded px-2.5 py-1 text-xs font-semibold {{ $license->status === 'active' ? 'bg-[#C7F36B] text-[#111521]' : 'bg-red-500/15 text-red-600 dark:text-red-400' }}">
                            {{ $license->status === 'active' ? 'فعال' : $license->status }}
                        </span>
                    </div>

                    <div class="border-t border-[var(--nv-border)] pt-4">
                        <h2 class="text-xs font-semibold text-[var(--nv-muted)] mb-2">دامنه‌های متصل</h2>
                        @if($license->activations->isEmpty())
                            <p class="text-xs text-[var(--nv-muted)]">هنوز دامنه‌ای روی این لایسنس فعال نشده است. کلید را در پنل CMS وارد کنید تا دامنه ثبت شود.</p>
                        @else
                            <div class="divide-y divide-[var(--nv-border)]">
                                @foreach($license->activations as $activation)
                                    <div class="py-2.5 flex flex-wrap items-center justify-between gap-3 text-sm">
                                        <div>
                                            <span class="font-mono text-[var(--nv-text)]" dir="ltr">{{ $activation->domain }}</span>
                                            <span class="text-xs text-[var(--nv-muted)] ms-2">({{ $activation->status }})</span>
                                        </div>
                                        @if($activation->status === 'active')
                                            <form method="post" action="{{ route('portal.activations.deactivate', $activation) }}">
                                                @csrf
                                                <button type="submit" class="min-h-[44px] rounded-md border border-amber-500/40 bg-amber-500/10 px-3.5 py-2 text-xs font-medium text-amber-800 dark:text-amber-300 hover:bg-amber-500/20 transition-colors">
                                                    آزادسازی و انتقال دامنه
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-8 text-center space-y-3">
                    <p class="text-sm text-[var(--nv-muted)]">هنوز لایسنسی برای این حساب ثبت نشده است.</p>
                    <a href="{{ route('landing') }}#pricing" class="inline-flex items-center justify-center min-h-[44px] rounded-lg bg-[var(--nv-violet)] text-white px-5 py-2 text-xs font-semibold hover:bg-[var(--nv-violet-hover)]">
                        مشاهده تعرفه‌ها و خرید لایسنس
                    </a>
                </div>
            @endforelse
        </div>

        <div x-show="isDownloads" class="space-y-4">
            @forelse($products as $product)
                <div class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-5 sm:p-6 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-bold text-base">{{ $product->name }}</h2>
                        <span class="font-mono text-xs bg-[var(--nv-surface-alt)] border border-[var(--nv-border)] px-2.5 py-1 rounded">v{{ $product->latest_version }}</span>
                    </div>
                    @if($product->releases->isEmpty())
                        <p class="text-xs text-[var(--nv-muted)]">هنوز بسته‌ای برای دانلود منتشر نشده است.</p>
                    @else
                        <div class="divide-y divide-[var(--nv-border)]">
                            @foreach($product->releases as $release)
                                <div class="py-3 flex flex-wrap items-center justify-between gap-3 text-sm">
                                    <div>
                                        <span class="font-semibold">نسخه {{ $release->version }}</span>
                                        @if($release->changelog)
                                            <span class="text-xs text-[var(--nv-muted)] ms-2">{{ $release->changelog }}</span>
                                        @endif
                                    </div>
                                    <a href="{{ route('portal.releases.download', $release) }}" class="inline-flex items-center justify-center min-h-[44px] rounded-lg bg-[var(--nv-violet)] text-white px-4 py-2 text-xs font-semibold hover:bg-[var(--nv-violet-hover)] transition-colors">
                                        دانلود ZIP
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-8 text-center text-sm text-[var(--nv-muted)]">
                    محصول فعالی برای دانلود وجود ندارد. برای دسترسی به فایل‌ها ابتدا یکی از پلن‌ها را تهیه کنید.
                </div>
            @endforelse
        </div>
    </div>
@endsection
