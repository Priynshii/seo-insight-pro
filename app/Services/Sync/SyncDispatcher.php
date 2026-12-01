<?php

namespace App\Services\Sync;

use App\Jobs\SyncWebsite;
use App\Models\Website;
use Carbon\CarbonImmutable;

class SyncDispatcher
{
    /** Null: website ready nahi, ya uska sync pehle se chal raha hai. */
    public function dispatch(Website $website, int $days): bool
    {
        if (! WebsiteImporter::canSync($website)) {
            return false;
        }

        $unfinished = $website->syncLogs()->whereIn('status', ['pending', 'running']);

        // Ek ghante se atke hue purane syncs band karein
        (clone $unfinished)->where('started_at', '<', now()->subHour())
            ->update(['status' => 'failed', 'finished_at' => now(), 'message' => 'Timed out. Is the queue worker running?']);

        if ((clone $unfinished)->exists()) {
            return false;
        }

        $log = $website->syncLogs()->create(['status' => 'pending', 'started_at' => now(), 'attempts' => 0]);

        // Search Console ki dates Pacific Time mein hoti hain
        $to = CarbonImmutable::now('America/Los_Angeles')->subDay();

        SyncWebsite::dispatch($log->id, $to->subDays($days - 1)->toDateString(), $to->toDateString());

        return true;
    }
}
