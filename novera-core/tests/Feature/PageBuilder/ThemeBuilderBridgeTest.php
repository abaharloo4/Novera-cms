<?php

declare(strict_types=1);

use App\PageBuilder\Domain\ThemeBuilderBridge;
use App\Plugins\Registries\ExtensionRegistry;

it('returns empty template safely when no theme builder extension is registered', function (): void {
    $bridge = new ThemeBuilderBridge(new ExtensionRegistry);

    $result = $bridge->resolveTemplate('header', [
        ['id' => 'h1', 'template_type' => 'header', 'priority' => 10, 'include' => ['entire_site']],
    ], []);

    expect($result)->toBe(['template_id' => null, 'has_conflict' => false]);
});

it('delegates template resolution to the registered theme builder extension', function (): void {
    $registry = new ExtensionRegistry;
    $fakeResolver = new class
    {
        /**
         * @param  list<array<string, mixed>>  $templates
         * @param  array<string, mixed>  $context
         * @return array{template_id: string|null, has_conflict: bool}
         */
        public function resolve(array $templates, string $templateType, array $context): array
        {
            return ['template_id' => "matched-{$templateType}", 'has_conflict' => false];
        }
    };

    $registry->registerCoreExtension('templates', ThemeBuilderBridge::EXTENSION_KEY, $fakeResolver);

    $bridge = new ThemeBuilderBridge($registry);
    $result = $bridge->resolveTemplate('single', [], ['post_type' => 'post']);

    expect($result)->toBe(['template_id' => 'matched-single', 'has_conflict' => false]);
});
