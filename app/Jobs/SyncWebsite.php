<?php

namespace App\Jobs;

use App\Models\SyncLog;
use App\Services\Google\SearchConsoleException;
use App\Services\Sync\WebsiteImporter;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SyncWebsite implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    // config/queue.php ke retry_after (900) se kam hona chahiye
    public int $timeout = 600;

    public function __construct(public int $syncLogId, public string $from, public string $to)
    {
    }

    /** Retry se pehle wait (seconds) */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(WebsiteImporter $importer): void
    {
        $log = SyncLog::find($this->syncLogId);

        if (! $log || ! in_array($log->status, ['pending', 'running'], true)) {
            return;
        }

        $log->update(['status' => 'running', 'attempts' => $this->attempts()]);

        try {
            $counts = $importer->import($log->website, CarbonImmutable::parse($this->from), CarbonImmutable::parse($this->to));
        } catch (Throwable $e) {
            $log->update(['status' => 'pending', 'message' => $this->safeMessage($e)]);

            throw $e; // queue dobara koshish karegi
        }

        $log->update([
            'status' => 'success',
            'finished_at' => now(),
            'message' => $counts['daily'] === 0 ? 'Google returned no data for this period.' : 'Sync completed.',
            'meta' => $counts + ['from' => $this->from, 'to' => $this->to],
        ]);
    }

    /** Saari koshishein fail hone par */
    public function failed(?Throwable $e): void
    {
        SyncLog::whereKey($this->syncLogId)->update([
            'status' => 'failed',
            'finished_at' => now(),
            'message' => $this->safeMessage($e),
        ]);
    }

    // Database mein sirf safe message; technical detail Laravel log mein
    private function safeMessage(?Throwable $e): string
    {
        return $e instanceof SearchConsoleException ? $e->getMessage() : 'Unexpected error. Check the application log.';
    }
}
