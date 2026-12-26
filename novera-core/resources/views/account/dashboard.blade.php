@extends('account.layout')

@section('title', 'پنل کاربری — نوورا CMS')

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold">سلام، {{ $member->name }}</h1>
                <p class="text-sm text-[var(--nv-muted)] mt-1">
                    ایمیل: <span class="font-mono" dir="ltr">{{ $member->email }}</span>
                    @if($member->mobile)
                        <span class="mx-2">|</span>
                        موبایل: <span class="font-mono" dir="ltr">{{ $member->mobile }}</span>
                    @endif
                </p>
            </div>
            <span class="inline-flex items-center self-start rounded bg-[#C7F36B] px-3 py-1 text-xs font-semibold text-[#111521]">
                وضعیت حساب: فعال
            </span>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <section class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-6 space-y-4">
                <h2 class="font-bold text-base">ویرایش مشخصات</h2>
                <form method="post" action="{{ route('novera.account.profile.update') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="profile-name" class="block text-sm font-medium mb-1.5">نام و نام خانوادگی</label>
                        <input id="profile-name" type="text" name="name" value="{{ old('name', $member->name) }}" required class="w-full min-h-[44px] rounded-lg border border-[var(--nv-border)] bg-[var(--nv-bg)] px-3.5 py-2 text-sm">
                        @error('name')<p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="profile-email" class="block text-sm font-medium mb-1.5">ایمیل</label>
                        <input id="profile-email" type="email" name="email" value="{{ old('email', $member->email) }}" required dir="ltr" class="w-full min-h-[44px] text-start rounded-lg border border-[var(--nv-border)] bg-[var(--nv-bg)] px-3.5 py-2 text-sm">
                        @error('email')<p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="profile-mobile" class="block text-sm font-medium mb-1.5">شماره موبایل</label>
                        <input id="profile-mobile" type="tel" name="mobile" value="{{ old('mobile', $member->mobile) }}" placeholder="09123456789" dir="ltr" class="w-full min-h-[44px] text-start rounded-lg border border-[var(--nv-border)] bg-[var(--nv-bg)] px-3.5 py-2 text-sm font-mono">
                        @error('mobile')<p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="min-h-[44px] rounded-lg bg-[var(--nv-violet)] text-white px-5 py-2.5 text-sm font-semibold hover:bg-[var(--nv-violet-hover)] transition-colors">
                        ذخیره تغییرات
                    </button>
                </form>
            </section>

            <section class="rounded-xl border border-[var(--nv-border)] bg-[var(--nv-surface)] p-6 space-y-4">
                <h2 class="font-bold text-base">تغییر رمز عبور</h2>
                <form method="post" action="{{ route('novera.account.password.update') }}" class="space-y-4">
                    @csrf
                    <x-password-input
                        name="current_password"
                        id="current-password"
                        label="رمز عبور فعلی"
                        autocomplete="current-password"
                        :required="true"
                    />
                    <x-password-input
                        name="password"
                        id="new-password"
                        label="رمز عبور جدید (حداقل ۸ کاراکتر)"
                        autocomplete="new-password"
                        :required="true"
                        minlength="8"
                    />
                    <x-password-input
                        name="password_confirmation"
                        id="new-password-confirmation"
                        label="تکرار رمز عبور جدید"
                        autocomplete="new-password"
                        :required="true"
                        minlength="8"
                    />
                    <button type="submit" class="min-h-[44px] rounded-lg border border-[var(--nv-border)] bg-[var(--nv-surface-alt)] px-5 py-2.5 text-sm font-semibold hover:border-[var(--nv-violet)] transition-colors">
                        تغییر رمز عبور
                    </button>
                </form>
            </section>
        </div>

        @if(! empty($customSections))
            {!! implode('', $customSections) !!}
        @endif
    </div>
@endsection
