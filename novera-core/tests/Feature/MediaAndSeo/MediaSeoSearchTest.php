<?php

declare(strict_types=1);

use App\Media\Actions\MediaManager;
use App\SeoSearch\Actions\RedirectManager;
use App\SeoSearch\Domain\DatabaseSearchProvider;
use Illuminate\Support\Facades\Storage;

it('rejects PHP polyglot uploads, sanitizes SVGs, and protects in-use media', function (): void {
    Storage::fake('public');
    $media = new MediaManager;

    expect(fn () => $media->storeRaw('shell.jpg', 'image/jpeg', '<?php system($_GET["c"]); ?>'))
        ->toThrow(InvalidArgumentException::class);

    $svg = $media->storeRaw(
        'logo.svg',
        'image/svg+xml',
        '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><rect onclick="evil()" width="10" height="10"/></svg>',
    );

    $stored = Storage::disk('public')->get($svg->path);
    expect($stored)->not->toContain('<script>');
    expect($stored)->not->toContain('onclick');

    $media->attachUsage($svg, 'entry', '10', 'featured_image');
    expect(fn () => $media->delete($svg))->toThrow(RuntimeException::class);

    $media->delete($svg, force: true);
    expect(Storage::disk('public')->exists($svg->path))->toBeFalse();
});

it('creates redirects, counts hits, and rejects redirect loops', function (): void {
    $redirects = new RedirectManager;

    $redirects->create('/old-page', '/new-page', 301);
    $resolved = $redirects->resolve('/old-page/');

    expect($resolved?->target_path)->toBe('/new-page');
    expect($resolved?->fresh()?->hits)->toBe(1);

    expect(fn () => $redirects->create('/new-page', '/old-page'))
        ->toThrow(InvalidArgumentException::class);
});

it('searches Persian content identically across Arabic ye/kaf and ZWNJ variants', function (): void {
    $search = new DatabaseSearchProvider;

    $search->index('post', '1', 'fa', 'راهنمای خرید کیف‌پول چرمی', 'kif-pool', 'بهترین کیف پول دست‌دوز', '/blog/kif-pool');
    $search->index('post', '2', 'fa', 'آموزش طراحی سایت', 'web-design', 'نوورا سی ام اس', '/blog/web-design');

    $r1 = $search->search('كيف پول', 'fa');
    $r2 = $search->search('کیفپول', 'fa');

    expect($r1)->toHaveCount(1);
    expect($r1[0]['document_id'])->toBe('1');
    expect($r2[0]['document_id'])->toBe('1');
    expect($search->suggest('راهنما', 'fa'))->toBe(['راهنمای خرید کیف‌پول چرمی']);
});
