<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

final class MakeThemeCommand extends Command
{
    protected $signature = 'make:theme {slug : Theme slug} {--name= : Display name} {--parent=novera-default : Parent theme slug}';

    protected $description = 'Scaffold a new Novera CMS theme or child theme';

    public function handle(): int
    {
        $slug = strtolower(trim((string) $this->argument('slug')));
        if (preg_match('/^[a-z0-9\-]+$/', $slug) !== 1) {
            $this->error('Theme slug must contain only lowercase letters, numbers, and hyphens.');

            return self::FAILURE;
        }

        $displayName = trim((string) ($this->option('name') ?? ''));
        if ($displayName === '') {
            $displayName = Str::headline($slug);
        }

        $parent = trim((string) ($this->option('parent') ?? ''));
        $targetDir = base_path('extensions/themes/'.$slug);

        if (File::isDirectory($targetDir)) {
            $this->error("Theme directory already exists: {$targetDir}");

            return self::FAILURE;
        }

        File::ensureDirectoryExists($targetDir.'/views/storefront');

        $manifest = [
            'id' => $slug,
            'name' => $displayName,
            'version' => '0.1.0',
            'parent' => $parent !== '' ? $parent : null,
        ];

        $tokens = [
            'light' => [
                'color.primary' => '#6658E8',
                'color.surface' => '#F4F6FA',
                'color.ink' => '#111521',
            ],
            'dark' => [
                'color.primary' => '#6658E8',
                'color.surface' => '#111521',
                'color.ink' => '#F4F6FA',
            ],
        ];

        File::put($targetDir.'/theme.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");
        File::put($targetDir.'/tokens.json', json_encode($tokens, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");

        $this->info("Theme scaffolded at {$targetDir}");

        return self::SUCCESS;
    }
}
