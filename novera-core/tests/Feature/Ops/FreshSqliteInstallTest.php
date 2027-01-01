<?php

declare(strict_types=1);

use App\PageBuilder\Models\BuilderDocument;
use Illuminate\Support\Facades\DB;

it('writes an absolute SQLite path into .env, creates the file, and publishes an initial home page from fresh install', function (): void {
    $envPath = base_path('.env');
    $hadEnv = is_file($envPath);
    $envBackup = $hadEnv ? (string) file_get_contents($envPath) : null;

    $sqliteFilename = 'fresh_install_probe.sqlite';
    $expectedSqlitePath = str_replace('\\', '/', database_path($sqliteFilename));

    $previousDefaultConnection = (string) config('database.default');
    $previousSqliteDatabase = config('database.connections.sqlite.database');
    $previousSqlitePdo = $previousDefaultConnection === 'sqlite' ? DB::connection('sqlite')->getPdo() : null;
    $previousAppKey = config('app.key');

    try {
        if ($hadEnv) {
            unlink($envPath);
        }
        @unlink($expectedSqlitePath);

        $response = $this->post(route('novera.installer.store'), [
            'db_connection' => 'sqlite',
            'db_database' => $sqliteFilename,
            'site_name' => 'سایت تازه نصب',
            'admin_email' => 'admin@fresh.test',
            'admin_password' => 'StrongPass#1234',
            'locale' => 'fa',
        ]);

        $response->assertRedirect(route('novera.home'));

        expect(is_file($expectedSqlitePath))->toBeTrue();
        expect(is_file($envPath))->toBeTrue();

        $envContents = (string) file_get_contents($envPath);
        expect($envContents)->toContain('DB_CONNECTION=sqlite');
        expect($envContents)->toContain('DB_DATABASE='.$expectedSqlitePath);

        $home = BuilderDocument::query()
            ->where('slug', 'home')
            ->where('locale', 'fa')
            ->first();

        expect($home)->not->toBeNull();
        expect($home?->status)->toBe('published');

        $this->get('/')
            ->assertOk()
            ->assertSee('سایت تازه نصب', false);
    } finally {
        DB::purge('sqlite');
        config([
            'app.key' => $previousAppKey,
            'database.default' => $previousDefaultConnection,
            'database.connections.sqlite.database' => $previousSqliteDatabase,
        ]);
        DB::setDefaultConnection($previousDefaultConnection);
        if ($previousSqlitePdo !== null) {
            if ($previousSqlitePdo->inTransaction()) {
                $previousSqlitePdo->rollBack();
            }
            DB::connection('sqlite')->setPdo($previousSqlitePdo);
            DB::connection('sqlite')->setReadPdo($previousSqlitePdo);
        }

        if ($hadEnv && $envBackup !== null) {
            file_put_contents($envPath, $envBackup);
        } elseif (! $hadEnv && is_file($envPath)) {
            @unlink($envPath);
        }

        @unlink($expectedSqlitePath);
    }
});
