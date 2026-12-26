@props([
    'name' => 'password',
    'id' => null,
    'label' => 'رمز عبور',
    'required' => false,
    'minlength' => null,
    'autocomplete' => 'current-password',
    'placeholder' => '',
])

@php
    $inputId = $id ?? $name;
@endphp

<div>
    @if($label)
        <label for="{{ $inputId }}" class="block text-sm font-medium mb-1">{{ $label }}</label>
    @endif
    <div class="relative" x-data="passwordToggle">
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="password"
            :type="inputType"
            autocomplete="{{ $autocomplete }}"
            @if($required) required @endif
            @if($minlength) minlength="{{ $minlength }}" @endif
            @if($placeholder !== '') placeholder="{{ $placeholder }}" @endif
            {{ $attributes->merge(['class' => 'w-full rounded-lg border border-stone-300 dark:border-stone-700 bg-white dark:bg-stone-950 ps-3 pe-10 py-2 text-sm text-stone-900 dark:text-stone-100 focus:outline-none focus:ring-2 focus:ring-teal-500']) }}
        >
        <button
            type="button"
            @click="toggle"
            :aria-label="ariaLabel"
            :aria-pressed="visible"
            class="absolute inset-y-0 end-0 flex items-center px-3 text-stone-500 hover:text-stone-700 dark:text-stone-400 dark:hover:text-stone-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 rounded-e-lg"
        >
            <svg x-show="hidden" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
            <svg x-show="visible" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                <line x1="2" x2="22" y1="2" y2="22"/>
            </svg>
        </button>
    </div>
    @error($name)
        <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
    @enderror
</div>
