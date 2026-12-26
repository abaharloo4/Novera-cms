<?php

declare(strict_types=1);

use App\Localization\Domain\LocaleManager;

it('resolves Persian RTL as default and English LTR via /en prefix', function (): void {
    $manager = new LocaleManager;

    $fa = $manager->resolveFromPath('/درباره-ما');
    $en = $manager->resolveFromPath('/en/about-us');

    expect($fa->code)->toBe('fa');
    expect($fa->isRtl())->toBeTrue();
    expect($manager->stripPrefix('/درباره-ما', $fa))->toBe('/درباره-ما');

    expect($en->code)->toBe('en');
    expect($en->isRtl())->toBeFalse();
    expect($manager->stripPrefix('/en/about-us', $en))->toBe('/about-us');
});

it('generates localized paths and hreflang maps with x-default', function (): void {
    $manager = new LocaleManager;

    $hreflangs = $manager->hreflangMap('https://novera.ir', [
        'fa' => '/about',
        'en' => '/about',
    ]);

    expect($hreflangs)->toBe([
        'fa' => 'https://novera.ir/about',
        'en' => 'https://novera.ir/en/about',
        'x-default' => 'https://novera.ir/about',
    ]);
});
