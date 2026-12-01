<?php

namespace App\Console\Commands;

use App\Models\Website;
use App\Services\Sync\SyncDispatcher;
use Illuminate\Console\Command;

class SyncWebsites extends Command
{
    protected $signature = 'app:sync-websites {--days=7 : Kitne pichhle din}';

    protected $description = 'Connected Search Console websites ka sync queue karein';

    public function handle(SyncDispatcher $dispatcher): int
    {
        $days = (int) $this->option('days');

        if ($days < 1 || $days > 480) {
            $this->error('--days 1 se 480 ke beech hona chahiye.');

            return self::FAILURE;
        }

        $queued = Website::where('data_source', Website::SOURCE_GSC)->where('status', 'active')->get()
            ->filter(fn (Website $website) => $dispatcher->dispatch($website, $days))
            ->count();

        $this->info("Queued: $queued");

        return self::SUCCESS;
    }
}
