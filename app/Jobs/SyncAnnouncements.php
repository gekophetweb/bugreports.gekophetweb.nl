<?php

namespace App\Jobs;

use App\Announcements\PhpNetFeed;
use App\Models\Language;
use App\Models\SyncRun;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Reads the php.net feed on a queue worker: the scheduler sits on the internal network only and
 * cannot reach php.net. Logged as a SyncRun, so a failing feed shows in Admin → Sync instead of
 * vanishing. A failure is not rethrown: the next run (5 minutes later) simply tries again.
 */
class SyncAnnouncements implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public const SOURCE = 'php.net';

    public int $tries = 1;

    public int $timeout = 120;

    /** A worker killed mid-run must not block the next runs for long. */
    public int $uniqueFor = 600;

    public function handle(PhpNetFeed $feed): void
    {
        $language = Language::query()->enabled()->where('slug', PhpNetFeed::LANGUAGE)->first();
        if (! $language) {
            return;
        }

        $run = SyncRun::query()->create([
            'source' => self::SOURCE,
            'feed' => PhpNetFeed::URL,
            'language_id' => $language->id,
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $run->created_count = $feed->sync();
            $run->status = 'ok';
        } catch (Throwable $e) {
            $run->status = 'failed';
            $run->error = mb_substr($e->getMessage(), 0, 2000);
            Log::warning("Sync php.net failed: {$e->getMessage()}");
        }

        $run->finished_at = now();
        $run->save();
    }
}
