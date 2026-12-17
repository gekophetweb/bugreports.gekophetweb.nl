<?php

namespace App\Console\Commands;

use App\Jobs\SyncAnnouncements as SyncAnnouncementsJob;
use Illuminate\Console\Command;

/** Queues the php.net read: the scheduler that runs this has no internet access, the queue worker has. */
class SyncAnnouncements extends Command
{
    protected $signature = 'announcements:sync';

    protected $description = 'Queue a read of the php.net news feed for security announcements (new ones are emailed)';

    public function handle(): int
    {
        SyncAnnouncementsJob::dispatch();
        $this->info('Queued the php.net feed.');

        return self::SUCCESS;
    }
}
