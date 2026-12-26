<?php

declare(strict_types=1);

namespace App\Console\Commands\Scheduler;

use App\Content\Actions\EntryManager;
use Illuminate\Console\Command;

final class PublishScheduledCommand extends Command
{
    protected $signature = 'novera:publish-scheduled';

    protected $description = 'Publish scheduled entries whose publish time has arrived';

    public function __construct(
        private readonly EntryManager $entryManager,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = $this->entryManager->publishDueScheduled();
        $this->info("{$count} scheduled entry(ies) published.");

        return 0;
    }
}
