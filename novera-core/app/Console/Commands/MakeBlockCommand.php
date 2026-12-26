<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

final class MakeBlockCommand extends Command
{
    protected $signature = 'make:block {type : Block type key (e.g. promo_banner)} {--plugin= : Target plugin slug in vendor/name format}';

    protected $description = 'Scaffold a Page Builder BlockDefinition class';

    public function handle(): int
    {
        $type = strtolower(trim((string) $this->argument('type')));
        if (preg_match('/^[a-z0-9_\.\-]+$/', $type) !== 1) {
            $this->error('Block type may only contain lowercase letters, numbers, dots, underscores, and hyphens.');

            return self::FAILURE;
        }

        $className = Str::studly(str_replace(['.', '-'], '_', $type)).'Block';
        $plugin = trim((string) ($this->option('plugin') ?? ''));

        if ($plugin !== '') {
            $targetPath = base_path('extensions/plugins/'.$plugin.'/src/Blocks/'.$className.'.php');
            $namespace = collect(explode('/', $plugin))->map(static fn (string $p): string => Str::studly($p))->implode('\\').'\\Blocks';
        } else {
            $targetPath = app_path('PageBuilder/Blocks/'.$className.'.php');
            $namespace = 'App\\PageBuilder\\Blocks';
        }

        if (File::exists($targetPath)) {
            $this->error("Block class already exists: {$targetPath}");

            return self::FAILURE;
        }

        File::ensureDirectoryExists(dirname($targetPath));

        File::put($targetPath, <<<PHP
<?php

declare(strict_types=1);

namespace {$namespace};

use App\PageBuilder\Domain\BlockDefinition;

final class {$className}
{
    public static function definition(): BlockDefinition
    {
        return new BlockDefinition(
            type: '{$type}',
            label: '{$type}',
            category: 'content',
            icon: 'square',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'text' => ['type' => 'text', 'label' => 'Text'],
            ],
            renderer: static fn (array \$settings, string \$childrenHtml, string \$className): string =>
                '<div class="'.e(\$className).'">'.e((string) (\$settings['text'] ?? '')).\$childrenHtml.'</div>',
        );
    }
}

PHP);

        $this->info("Block scaffolded at {$targetPath}");

        return self::SUCCESS;
    }
}
