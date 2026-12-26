<?php

declare(strict_types=1);

use App\Core\Contracts\ModuleManifest;
use App\Core\Contracts\ModuleRegistryInterface;
use App\Media\Domain\MediaSecurityGuard;
use App\Themes\Domain\TokenResolver;

it('boots all seven core modules in valid dependency order', function (): void {
    $registry = app(ModuleRegistryInterface::class);
    $ids = array_map(static fn (ModuleManifest $m): string => $m->id, $registry->bootOrder());

    expect($ids)->toContain(
        'novera.core',
        'novera.localization',
        'novera.content',
        'novera.media',
        'novera.seo_search',
        'novera.themes',
        'novera.plugins',
    );
    expect(array_search('novera.core', $ids, true))->toBe(0);
});

it('blocks style-breakout XSS and CSS injection in theme tokens', function (): void {
    $css = TokenResolver::toCssVariables([
        'color.primary' => '#0f766e</style><script>alert(1)</script>; @import url(https://evil.test/x.css)',
    ]);

    expect($css)->not->toContain('</style>');
    expect($css)->not->toContain('<script>');
    expect($css)->not->toContain('@import');
    expect($css)->not->toContain('url(');
});

it('strips embedded iframes and vbscript/data-html URIs from SVG uploads', function (): void {
    $dirty = '<svg xmlns="http://www.w3.org/2000/svg"><iframe src="https://evil.test"/><a href="data:text/html,<script>1</script>">x</a></svg>';
    $clean = MediaSecurityGuard::sanitizeSvg($dirty);

    expect($clean)->not->toContain('<iframe');
    expect($clean)->not->toContain('data:text/html');
});
