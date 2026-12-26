<?php

declare(strict_types=1);

use App\Core\Actions\RbacManager;
use App\Ops\Actions\CreateSuperAdmin;
use App\Ops\Actions\EnvWriter;
use Illuminate\Console\Scheduling\Schedule;

it('defaults session and cache drivers to file for DB-less installer boot (T03-01)', function (): void {
    $envExample = (string) file_get_contents(base_path('.env.example'));

    expect($envExample)->toContain('SESSION_DRIVER=file');
    expect($envExample)->toContain('CACHE_STORE=file');

    $sessionConfigSrc = (string) file_get_contents(config_path('session.php'));
    $cacheConfigSrc = (string) file_get_contents(config_path('cache.php'));

    expect($sessionConfigSrc)->toContain("env('SESSION_DRIVER', 'file')");
    expect($cacheConfigSrc)->toContain("env('CACHE_STORE', 'file')");
});

it('writes commented and uncommented env keys safely, quotes special chars, and rejects newlines (T03-02)', function (): void {
    $tmp = tempnam(sys_get_temp_dir(), 'nvr_env_');
    file_put_contents($tmp, "DB_CONNECTION=sqlite\n# DB_HOST=127.0.0.1\n# DB_PASSWORD=\nAPP_NAME=Laravel\n");

    try {
        $writer = new EnvWriter;
        $writer->set($tmp, [
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => 'db.example.ir',
            'DB_PASSWORD' => 'p@ss #word with spaces',
            'APP_NAME' => 'Novera CMS',
        ]);

        $written = (string) file_get_contents($tmp);
        expect($written)->toContain('DB_CONNECTION=mysql');
        expect($written)->toContain('DB_HOST=db.example.ir');
        expect($written)->toContain('DB_PASSWORD="p@ss #word with spaces"');
        expect($written)->toContain('APP_NAME="Novera CMS"');

        expect(fn () => $writer->set($tmp, ['DB_PASSWORD' => "bad\nINJECT=1"]))
            ->toThrow(InvalidArgumentException::class);
    } finally {
        @unlink($tmp);
    }
});

it('creates a super-admin via shared CreateSuperAdmin action with super-admin role (T03-04)', function (): void {
    $user = app(CreateSuperAdmin::class)->handle(
        email: 'owner@novera.ir',
        password: 'StrongPassword#2026',
    );

    expect($user->hasRole(RbacManager::SUPER_ADMIN_SLUG))->toBeTrue();
    $this->actingAs($user)->get('/admin')->assertOk();
});

it('schedules novera:publish-scheduled every minute (T03-07)', function (): void {
    $schedule = app(Schedule::class);
    $event = collect($schedule->events())
        ->first(static fn ($e): bool => str_contains((string) $e->command, 'novera:publish-scheduled'));

    expect($event)->not->toBeNull();
    expect($event->expression)->toBe('* * * * *');
});

it('creates a published home page and ensures sqlite file when installer runs (1.3)', function (): void {
    $controller = file_get_contents(app_path('Ops/Http/Controllers/InstallerController.php'));
    $indexPhp = file_get_contents(public_path('index.php'));

    expect($indexPhp)->toContain('APP_KEY=');
    expect($indexPhp)->toContain('random_bytes(32)');
    expect($controller)->toContain('touch($dbPath)');
    expect($controller)->toContain('ensureInitialHomePage');
});
