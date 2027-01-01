<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\File;

it('loads active plugin service provider during fresh web boot when connection resolver is unset', function (): void {
    $slug = 'novera-test/web-boot-probe';
    $pluginDir = base_path('extensions/plugins/novera-test/web-boot-probe');
    $srcDir = $pluginDir.'/src';
    $tmpDb = tempnam(sys_get_temp_dir(), 'nv_webboot_');

    expect($tmpDb)->not->toBeFalse();
    $sqlitePath = $tmpDb.'.sqlite';
    @unlink($tmpDb);

    $providerClass = 'NoveraTest\\WebBootProbe\\WebBootProbeServiceProvider';

    $previousConnection = getenv('DB_CONNECTION');
    $previousDatabase = getenv('DB_DATABASE');
    $previousContainer = Container::getInstance();
    $previousFacadeApp = Facade::getFacadeApplication();
    $previousResolver = Model::getConnectionResolver();

    try {
        File::ensureDirectoryExists($srcDir);

        File::put($srcDir.'/WebBootProbeServiceProvider.php', <<<'PHP'
<?php

declare(strict_types=1);

namespace NoveraTest\WebBootProbe;

use Illuminate\Support\ServiceProvider;

final class WebBootProbeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->instance('novera.test.web_boot_probe_loaded', true);
    }
}
PHP);

        $pdo = new PDO('sqlite:'.$sqlitePath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec(<<<'SQL'
CREATE TABLE plugins (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    slug VARCHAR(120) NOT NULL UNIQUE,
    name VARCHAR(160) NOT NULL,
    version VARCHAR(32) NOT NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'installed',
    is_signed INTEGER NOT NULL DEFAULT 0,
    requires_ioncube INTEGER NOT NULL DEFAULT 0,
    manifest_json TEXT NOT NULL,
    error_count INTEGER NOT NULL DEFAULT 0,
    last_error TEXT NULL,
    created_at TEXT NULL,
    updated_at TEXT NULL
)
SQL);

        $manifestJson = json_encode([
            'id' => $slug,
            'name' => 'Web Boot Probe',
            'version' => '1.0.0',
            'capabilities' => ['core.providers.register'],
            'autoload' => [
                'psr-4' => [
                    'NoveraTest\\WebBootProbe\\' => 'src/',
                ],
            ],
            'providers' => [$providerClass],
        ], JSON_THROW_ON_ERROR);

        $stmt = $pdo->prepare('INSERT INTO plugins (slug, name, version, status, manifest_json) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$slug, 'Web Boot Probe', '1.0.0', 'active', $manifestJson]);
        $pdo = null;

        putenv('DB_CONNECTION=sqlite');
        putenv('DB_DATABASE='.$sqlitePath);
        $_ENV['DB_CONNECTION'] = 'sqlite';
        $_ENV['DB_DATABASE'] = $sqlitePath;
        $_SERVER['DB_CONNECTION'] = 'sqlite';
        $_SERVER['DB_DATABASE'] = $sqlitePath;

        Model::unsetConnectionResolver();

        /** @var Application $freshApp */
        $freshApp = require base_path('bootstrap/app.php');
        $freshApp->make(Kernel::class)->bootstrap();

        expect($freshApp->bound('novera.test.web_boot_probe_loaded'))->toBeTrue();
        expect($freshApp->getProvider($providerClass))->not->toBeNull();
    } finally {
        if ($previousConnection === false) {
            putenv('DB_CONNECTION');
            unset($_ENV['DB_CONNECTION'], $_SERVER['DB_CONNECTION']);
        } else {
            putenv('DB_CONNECTION='.$previousConnection);
            $_ENV['DB_CONNECTION'] = $previousConnection;
            $_SERVER['DB_CONNECTION'] = $previousConnection;
        }

        if ($previousDatabase === false) {
            putenv('DB_DATABASE');
            unset($_ENV['DB_DATABASE'], $_SERVER['DB_DATABASE']);
        } else {
            putenv('DB_DATABASE='.$previousDatabase);
            $_ENV['DB_DATABASE'] = $previousDatabase;
            $_SERVER['DB_DATABASE'] = $previousDatabase;
        }

        Container::setInstance($previousContainer);
        if ($previousFacadeApp !== null) {
            Facade::setFacadeApplication($previousFacadeApp);
            Facade::clearResolvedInstances();
        }
        if ($previousResolver !== null) {
            Model::setConnectionResolver($previousResolver);
        }

        File::deleteDirectory(base_path('extensions/plugins/novera-test'));
        @unlink($sqlitePath);
    }
});
