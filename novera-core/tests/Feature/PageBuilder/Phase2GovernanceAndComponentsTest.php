<?php

declare(strict_types=1);

use App\PageBuilder\Domain\BlockPermissionPolicy;
use App\PageBuilder\Domain\ComponentUsageService;

it('tracks reusable component usage counts, blocks unsafe deletion, and detaches instances cleanly', function (): void {
    $service = new ComponentUsageService;

    $doc = [
        'schema_version' => 2,
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [
                ['id' => 'c_ref_1', 'type' => 'component', 'settings' => ['component_id' => 'hero_cta']],
                ['id' => 'c_ref_2', 'type' => 'component', 'settings' => ['component_id' => 'hero_cta']],
                ['id' => 'c_ref_3', 'type' => 'component', 'settings' => ['component_id' => 'footer_bar']],
            ],
        ]],
    ];

    expect($service->countUsage([$doc], 'hero_cta'))->toBe(2);
    expect($service->countUsage([$doc], 'footer_bar'))->toBe(1);
    expect($service->countUsage([$doc], 'unused'))->toBe(0);
    expect($service->canDelete([$doc], 'hero_cta'))->toBeFalse();
    expect($service->canDelete([$doc], 'unused'))->toBeTrue();

    $detached = $service->detach($doc, 'c_ref_1', [
        'id' => 'btn_src',
        'type' => 'button',
        'settings' => ['label' => 'شروع کنید', 'url' => '/start'],
        'style' => [],
        'children' => [],
    ]);

    expect($detached['sections'][0]['children'][0]['type'])->toBe('button');
    expect($detached['sections'][0]['children'][0]['id'])->toBe('c_ref_1');
    expect($service->countUsage([$detached], 'hero_cta'))->toBe(1);
});

it('enforces per-block and per-category permissions via BlockPermissionPolicy', function (): void {
    $policy = new BlockPermissionPolicy;

    $permissions = ['builder.edit', 'builder.category.basic'];
    expect($policy->canUseBlock('heading', 'basic', $permissions))->toBeTrue();
    expect($policy->canUseBlock('safe_html', 'basic', $permissions))->toBeFalse();

    $rawPerms = ['builder.edit', 'builder.category.basic', 'builder.raw_code'];
    expect($policy->canUseBlock('safe_html', 'basic', $rawPerms))->toBeTrue();

    $superPerms = ['*'];
    expect($policy->canUseBlock('pro.slider', 'pro', $superPerms))->toBeTrue();

    $blockSpecific = ['builder.block.video'];
    expect($policy->canUseBlock('video', 'media', $blockSpecific))->toBeTrue();
    expect($policy->canUseBlock('map', 'media', $blockSpecific))->toBeFalse();
});
