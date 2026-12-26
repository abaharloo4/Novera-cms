<?php

declare(strict_types=1);

use Novera\BuilderPro\Governance\ClientSafeGuard;
use Novera\BuilderPro\ThemeBuilder\TemplateAssignmentResolver;

it('blocks locked region edits and structural mutations in ClientSafeGuard', function (): void {
    $guard = new ClientSafeGuard;

    $prev = [
        'schema_version' => 1,
        'sections' => [[
            'id' => 'hero',
            'type' => 'section',
            'locked' => true,
            'settings' => ['text' => 'عنوان قفل‌شده'],
            'children' => [],
        ]],
    ];

    $tampered = $prev;
    $tampered['sections'][0]['settings']['text'] = 'تغییر غیرمجاز';

    expect(fn () => $guard->assertClientSafeMutation($prev, $tampered))
        ->toThrow(RuntimeException::class);

    $missingNode = ['schema_version' => 1, 'sections' => []];
    expect(fn () => $guard->assertClientSafeMutation($prev, $missingNode))
        ->toThrow(RuntimeException::class);
});

it('resolves highest-priority template assignment and detects conflicts', function (): void {
    $resolver = new TemplateAssignmentResolver;

    $templates = [
        ['id' => 'global-single', 'template_type' => 'single', 'priority' => 10, 'rules' => []],
        ['id' => 'cat-news-a', 'template_type' => 'single', 'priority' => 50, 'rules' => ['category' => 'news']],
        ['id' => 'cat-news-b', 'template_type' => 'single', 'priority' => 50, 'rules' => ['category' => 'news']],
    ];

    $result = $resolver->resolve($templates, 'single', ['category' => 'news']);
    expect($result['template_id'])->toBe('cat-news-a');
    expect($result['has_conflict'])->toBeTrue();

    $fallback = $resolver->resolve($templates, 'single', ['category' => 'other']);
    expect($fallback['template_id'])->toBe('global-single');
    expect($fallback['has_conflict'])->toBeFalse();
});
