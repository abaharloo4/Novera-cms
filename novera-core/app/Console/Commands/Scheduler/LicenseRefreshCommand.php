<?php

declare(strict_types=1);

namespace App\Console\Commands\Scheduler;

use App\Plugins\Actions\LicenseClient;
use Illuminate\Console\Command;

final class LicenseRefreshCommand extends Command
{
    protected $signature = 'novera:license:refresh';

    protected $description = 'Refresh cached license tokens from Novera Cloud';

    public function handle(LicenseClient $client): int
    {
        $count = $client->refreshAll();
        $this->info("Refreshed {$count} license token(s) from Novera Cloud.");

        return self::SUCCESS;
    }
}
