<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 space-y-5">
            <div>
                <h2 class="text-base font-bold text-gray-900 dark:text-white">ثبت و فعال‌سازی کلید لایسنس</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    کلید لایسنس خریداری‌شده از
                    <a href="{{ $this->cloudUrl }}" target="_blank" rel="noopener" class="text-primary-600 underline">پرتال نوورا کلود</a>
                    را وارد کنید تا محصول روی این دامنه فعال شود.
                </p>
            </div>

            <form wire:submit="activate" class="space-y-4">
                <div>
                    <label for="license-product" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">محصول</label>
                    <select id="license-product" wire:model="productId" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 px-3 py-2 text-sm">
                        <option value="builder-pro">صفحه‌ساز پرو (builder-pro)</option>
                        <option value="commerce">فروشگاه‌ساز نوورا (commerce)</option>
                    </select>
                    @error('productId') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="license-key" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">کلید لایسنس</label>
                    <input id="license-key" type="text" wire:model="licenseKey" dir="ltr" placeholder="NVR-XXXX-XXXX-XXXX" class="w-full text-start rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 px-3 py-2 text-sm font-mono">
                    @error('licenseKey') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="license-domain" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">دامنه فعال‌سازی</label>
                    <input id="license-domain" type="text" wire:model="domain" dir="ltr" class="w-full text-start rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 px-3 py-2 text-sm font-mono">
                    @error('domain') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <x-filament::button type="submit">
                    فعالسازی و اتصال به کلود
                </x-filament::button>
            </form>
        </div>

        <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 space-y-4">
            <h2 class="text-base font-bold text-gray-900 dark:text-white">لایسنس‌های فعال روی این هسته</h2>

            @if($this->cachedLicenses->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">هنوز هیچ لایسنسی روی این هسته ثبت نشده است.</p>
            @else
                <div class="space-y-3">
                    @foreach($this->cachedLicenses as $token)
                        <div class="rounded-lg border border-gray-200 dark:border-gray-800 p-4 text-sm space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-gray-900 dark:text-white">{{ $token->product_id }}</span>
                                <span class="rounded-full bg-success-50 dark:bg-success-950 px-2.5 py-0.5 text-xs font-medium text-success-700 dark:text-success-300">
                                    فعال
                                </span>
                            </div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                دامنه: <span class="font-mono" dir="ltr">{{ $token->domain }}</span>
                            </div>
                            @if($token->expires_at)
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    انقضا: <span dir="ltr">{{ $token->expires_at->format('Y-m-d') }}</span>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
