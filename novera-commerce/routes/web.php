<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::middleware(['web'])->group(function (): void {
    Route::get('/shop', static fn () => view('theme::storefront.shop', ['products' => []]))
        ->name('commerce.shop');
    Route::get('/shop/{slug}', static fn (string $slug) => view('theme::storefront.product', ['product' => null, 'slug' => $slug]))
        ->name('commerce.product');
    Route::get('/cart', static fn () => view('theme::storefront.cart', ['items' => []]))
        ->name('commerce.cart');
    Route::get('/checkout', static fn () => view('theme::storefront.checkout', ['gateways' => ['zarinpal', 'card_to_card']]))
        ->name('commerce.checkout');
});
