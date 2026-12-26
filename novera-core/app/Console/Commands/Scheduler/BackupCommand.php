<?php

declare(strict_types=1);

namespace App\Console\Commands\Scheduler;

use App\Ops\Actions\BackupManager;
use Illuminate\Console\Command;

final class BackupCommand extends Command
{
    protected $signature = 'novera:backup';

    protected $description = 'Create a logical backup of the Novera CMS instance';

    public function __construct(
        private readonly BackupManager $backupManager,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $result = $this->backupManager->create();
        $this->info("Backup created: {$result['path']} ({$result['size']} bytes)");

        return 0;
    }
}
