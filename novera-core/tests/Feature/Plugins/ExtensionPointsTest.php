<?php

declare(strict_types=1);

use App\Core\Contracts\HookBusInterface;
use App\PageBuilder\Domain\SlotHydrator;
use App\Plugins\Domain\PluginManifest;
use App\Plugins\Registries\ExtensionRegistry;

it('rejects plugin extension registration without required capability', function (): void {
    $registry = new ExtensionRegistry;
    $manifest = new PluginManifest(
        id: 'acme/limited',
        name: 'Limited Plugin',
        version: '1.0.0',
        capabilities: ['builder.blocks.register'],
    );
    $registry->registerPlugin($manifest);

    expect(fn () => $registry->registerExtension('routes', 'acme.route', static fn () => null, 'acme/limited'))
        ->toThrow(RuntimeException::class);

    expect(fn () => $registry->registerExtension('admin_resources', 'acme.res', 'SomeClass', 'acme/limited'))
        ->toThrow(RuntimeException::class);
});

it('collects dynamic reserved route prefixes from plugins', function (): void {
    $registry = new ExtensionRegistry;
    $manifest = new PluginManifest(
        id: 'acme/shop',
        name: 'Acme Shop',
        version: '1.0.0',
        capabilities: ['core.routes.register'],
    );
    $registry->registerPlugin($manifest);

    $registry->registerExtension('reserved_routes', 'acme.shop.paths', ['shop', 'cart', 'checkout'], 'acme/shop');

    $reserved = $registry->reservedRoutePrefixes();
    expect($reserved)->toContain('admin');
    expect($reserved)->toContain('shop');
    expect($reserved)->toContain('cart');
    expect($reserved)->toContain('checkout');
});

it('hydrates plugin-registered template_slots via SlotHydrator', function (): void {
    $registry = new ExtensionRegistry;
    $manifest = new PluginManifest(
        id: 'acme/slots',
        name: 'Acme Slots',
        version: '1.0.0',
        capabilities: ['theme.slots.register'],
    );
    $registry->registerPlugin($manifest);

    $registry->registerExtension(
        'template_slots',
        'acme.banner',
        static fn (array $ctx): string => '<span>سلام '.($ctx['name'] ?? '').'</span>',
        'acme/slots',
    );

    $hydrator = new SlotHydrator(app(HookBusInterface::class), $registry);
    $html = $hydrator->hydrate('<div><!-- @novera:slot:acme.banner --></div>', ['name' => 'نوورا']);

    expect($html)->toBe('<div><span>سلام نوورا</span></div>');
});
