<?php

declare(strict_types=1);

use App\Core\Actions\AuditLogger;
use App\Plugins\Actions\LicenseClient;
use App\Plugins\Actions\PluginManager;
use App\Plugins\Domain\PluginManifest;
use App\Plugins\Registries\ExtensionRegistry;
use App\Themes\Domain\TemplateResolver;
use App\Themes\Domain\TokenResolver;
use App\Themes\ViewModels\PageViewModel;

it('merges theme tokens with child/site overrides and compiles safe CSS variables', function (): void {
    $merged = TokenResolver::merge(
        themeDefaults: ['color.primary' => '#0f766e', 'color.bg' => '#fafaf9'],
        childOverrides: ['color.bg' => '#ffffff'],
        siteOverrides: ['color.primary' => '#1d4ed8'],
    );

    expect($merged)->toBe(['color.primary' => '#1d4ed8', 'color.bg' => '#ffffff']);

    $css = TokenResolver::toCssVariables($merged);
    expect($css)->toContain('--nv-color-primary: #1d4ed8;');
    expect($css)->toContain('--nv-color-bg: #ffffff;');
});

it('resolves templates in D-02 priority order and constructs DB-free ViewModels', function (): void {
    $resolved = TemplateResolver::resolve([
        'site_template' => 'builder-pro::single-portfolio',
        'child_view' => 'child::single',
        'theme_view' => 'default::single',
        'core_fallback' => 'core::single',
    ]);

    expect($resolved)->toBe('builder-pro::single-portfolio');

    $vm = new PageViewModel(
        title: 'درباره نوورا',
        slug: 'about',
        locale: 'fa',
        direction: 'rtl',
        compiledHtml: '<h1>درباره ما</h1>',
    );
    expect($vm->direction)->toBe('rtl');
});

it('enforces plugin capabilities, ionCube check, and circuit-breaker auto-disable', function (): void {
    $registry = new ExtensionRegistry;
    $manager = new PluginManager($registry, new AuditLogger);

    $manifest = PluginManifest::fromArray([
        'id' => 'novera/builder-pro',
        'name' => 'Novera Builder Pro',
        'version' => '1.0.0',
        'capabilities' => ['builder.blocks.register', 'builder.editor.extend'],
        'requires_ioncube' => true,
        'license_product_id' => 'builder-pro',
    ]);

    $plugin = $manager->install($manifest, isSigned: true);

    expect(fn () => $manager->activate($plugin, ioncubeAvailableOverride: false))
        ->toThrow(RuntimeException::class);

    $manager->activate($plugin, ioncubeAvailableOverride: true);

    $registry->registerExtension('blocks', 'pro.slider', ['label' => 'Slider'], source: 'novera/builder-pro');
    expect($registry->get('blocks', 'pro.slider'))->toBe(['label' => 'Slider']);

    expect(fn () => $registry->registerExtension('routes', 'shop', [], source: 'novera/builder-pro'))
        ->toThrow(RuntimeException::class);

    $manager->recordFatalError($plugin, 'fatal 1', circuitBreakerThreshold: 2);
    $manager->recordFatalError($plugin, 'fatal 2', circuitBreakerThreshold: 2);

    $plugin->refresh();
    expect($plugin->status)->toBe('auto_disabled');
});

it('caches raw signed license tokens and identifies canonical & staging domains', function (): void {
    $client = new LicenseClient;

    $cached = $client->storeSignedToken(
        productId: 'builder-pro',
        domain: 'https://www.Example.IR/admin',
        rawPayloadJson: '{"product":"builder-pro","domain":"example.ir"}',
        signatureBase64: 'c2lnbmF0dXJl',
        keyId: 'k1',
    );

    expect($cached->domain)->toBe('example.ir');
    expect($client->getCachedToken('builder-pro')?->signature_b64)->toBe('c2lnbmF0dXJl');

    expect(LicenseClient::isStagingOrLocalDomain('localhost:8000'))->toBeTrue();
    expect(LicenseClient::isStagingOrLocalDomain('staging.myshop.ir'))->toBeTrue();
    expect(LicenseClient::isStagingOrLocalDomain('myshop.ir'))->toBeFalse();
});
