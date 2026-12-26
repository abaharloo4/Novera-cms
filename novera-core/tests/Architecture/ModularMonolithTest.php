<?php

declare(strict_types=1);

arch('no debugging calls in application code')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed();

arch('domain layer stays framework-presentation agnostic')
    ->expect('App\Core\Domain')
    ->not->toUse([
        'Illuminate\Http',
        'Filament',
        'Livewire',
    ]);

arch('theme viewmodels do not access database or eloquent directly')
    ->expect('App\Themes\ViewModels')
    ->not->toUse([
        'Illuminate\Database',
        'Illuminate\Support\Facades\DB',
    ]);

arch('core stays free of commerce leakage')
    ->expect('App')
    ->not->toUse([
        'App\Commerce',
    ]);
