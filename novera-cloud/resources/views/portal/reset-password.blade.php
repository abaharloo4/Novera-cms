@extends('portal.layout')

@section('title', 'تنظیم رمز عبور جدید — نوورا کلود')

@section('content')
    <div class="max-w-md mx-auto bg-white dark:bg-stone-900 rounded-2xl border border-stone-200 dark:border-stone-800 p-6 shadow-xs space-y-5">
        <div class="space-y-1">
            <h1 class="text-xl font-bold">تنظیم رمز عبور جدید</h1>
            <p class="text-sm text-stone-500 dark:text-stone-400">رمز عبور جدید خود را وارد و تأیید کنید.</p>
        </div>

        <form method="post" action="{{ route('portal.password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="block text-sm font-medium mb-1">ایمیل</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email', $email) }}"
                    autocomplete="email"
                    required
                    class="w-full rounded-lg border border-stone-300 dark:border-stone-700 bg-white dark:bg-stone-950 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500"
                >
                @error('email')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <x-password-input
                name="password"
                id="reset-password"
                label="رمز عبور جدید (حداقل ۸ کاراکتر)"
                autocomplete="new-password"
                :required="true"
                minlength="8"
            />

            <x-password-input
                name="password_confirmation"
                id="reset-password-confirmation"
                label="تکرار رمز عبور جدید"
                autocomplete="new-password"
                :required="true"
                minlength="8"
            />

            <button type="submit" class="w-full rounded-xl bg-teal-700 text-white py-2.5 text-sm font-semibold hover:bg-teal-800 transition-colors">
                ذخیره رمز عبور جدید
            </button>
        </form>
    </div>
@endsection
