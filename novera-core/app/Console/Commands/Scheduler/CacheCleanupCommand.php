<?php

declare(strict_types=1);

namespace App\Console\Commands\Scheduler;

use Illuminate\Console\Command;

final class CacheCleanupCommand extends Command
{
    protected $signature = 'novera:cache:cleanup';

    protected $description = 'Clear application caches (views, config, routes)';

    public function handle(): int
    {
        $this->call('view:clear');
        $this->call('config:clear');
        $this->call('route:clear');

        $this->info('Caches cleared.');

        return 0;
    }
}
