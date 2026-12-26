<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

final class MakePluginCommand extends Command
{
    protected $signature = 'make:plugin {slug : Plugin slug in vendor/name format} {--name= : Display name}';

    protected $description = 'Scaffold a new Novera CMS plugin with manifest and service provider';

    public function handle(): int
    {
        $slug = strtolower(trim((string) $this->argument('slug')));
        if (preg_match('/^[a-z0-9\-]+\/[a-z0-9\-]+$/', $slug) !== 1) {
            $this->error('Plugin slug must match vendor/name format (lowercase alphanumeric and hyphens).');

            return self::FAILURE;
        }

        [$vendor, $name] = explode('/', $slug, 2);
        $displayName = trim((string) ($this->option('name') ?? ''));
        if ($displayName === '') {
            $displayName = Str::headline($name);
        }

        $targetDir = base_path('extensions/plugins/'.$slug);
        if (File::isDirectory($targetDir)) {
            $this->error("Plugin directory already exists: {$targetDir}");

            return self::FAILURE;
        }

        $namespace = Str::studly($vendor).'\\'.Str::studly($name);
        $providerClass = Str::studly($name).'ServiceProvider';

        File::ensureDirectoryExists($targetDir.'/src');
        File::ensureDirectoryExists($targetDir.'/routes');
        File::ensureDirectoryExists($targetDir.'/public');
        File::ensureDirectoryExists($targetDir.'/database/migrations');

        $manifest = [
            'id' => $slug,
            'name' => $displayName,
            'version' => '0.1.0',
            'core_compat' => '>=0.1.0',
            'capabilities' => [
                'core.providers.register',
                'core.routes.register',
                'core.permissions.register',
                'admin.nav.register',
                'admin.resources.register',
                'builder.blocks.register',
                'builder.templates.register',
                'theme.slots.register',
            ],
            'autoload' => [
                'psr-4' => [
                    $namespace.'\\' => 'src/',
                ],
            ],
            'providers' => [
                $namespace.'\\'.$providerClass,
            ],
        ];

        File::put($targetDir.'/plugin.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");
        File::put($targetDir.'/routes/web.php', "<?php\n\ndeclare(strict_types=1);\n\nuse Illuminate\\Support\\Facades\\Route;\n\n// Register plugin web routes here.\n");
        File::put($targetDir.'/src/'.$providerClass.'.php', <<<PHP
<?php

declare(strict_types=1);

namespace {$namespace};

use App\Plugins\Registries\ExtensionRegistry;
use Illuminate\Support\ServiceProvider;

final class {$providerClass} extends ServiceProvider
{
    public function boot(ExtensionRegistry \$registry): void
    {
        \$registry->registerExtension(
            'routes',
            '{$slug}.web',
            [
                'channel' => 'web',
                'file' => dirname(__DIR__).'/routes/web.php',
            ],
            source: '{$slug}',
        );
    }
}

PHP);

        $this->info("Plugin scaffolded at {$targetDir}");

        return self::SUCCESS;
    }
}
