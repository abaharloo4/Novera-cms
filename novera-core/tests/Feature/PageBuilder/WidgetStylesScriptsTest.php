<?php

declare(strict_types=1);

use App\PageBuilder\Domain\CompilerService;

it('tracks used widget types, emits only used widget styles, and lists scripts only for interactive widgets', function (): void {
    $compiler = app(CompilerService::class);

    $textOnly = $compiler->compile([
        'schema_version' => 3,
        'type' => 'page',
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [
                ['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'سلام']],
            ],
        ]],
    ]);

    expect($textOnly)->toHaveKeys(['used_types', 'scripts']);
    expect($textOnly['used_types'])->toContain('heading');
    expect($textOnly['scripts'])->toBe([]);
    expect($textOnly['css'])->not->toContain('.nb-icon-list');

    $withInteractive = $compiler->compile([
        'schema_version' => 3,
        'type' => 'page',
        'sections' => [[
            'id' => 's2',
            'type' => 'section',
            'children' => [
                ['id' => 't1', 'type' => 'tabs', 'settings' => ['items' => "تب ۱|متن ۱\nتب ۲|متن ۲"]],
                ['id' => 'l1', 'type' => 'icon_list', 'settings' => ['items' => 'آیتم یک']],
            ],
        ]],
    ]);

    expect($withInteractive['used_types'])->toContain('tabs');
    expect($withInteractive['used_types'])->toContain('icon_list');
    expect($withInteractive['scripts'])->toContain('resources/js/tabs.js');
    expect($withInteractive['css'])->toContain('.nb-icon-list');
});
