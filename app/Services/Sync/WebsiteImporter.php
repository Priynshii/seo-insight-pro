<?php

namespace App\Services\Sync;

use App\Models\Website;
use App\Services\Google\SearchConsoleClient;
use App\Services\Google\SearchConsoleException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Sirf wahi rows save hoti hain jo Google ne di hain. Missing din bhare nahi jate.
 */
class WebsiteImporter
{
    private const CHUNK_DAYS = 7;

    private const MAX_API_PAGES = 200;

    public function __construct(private readonly SearchConsoleClient $client)
    {
    }

    /** Website sync ke layak hai? */
    public static function canSync(Website $website): bool
    {
        return ! $website->isDemo()
            && $website->status === 'active'
            && $website->googleConnection?->connection_status === 'connected';
    }

    /** @return array{daily: int, queries: int, pages: int} */
    public function import(Website $website, CarbonImmutable $from, CarbonImmutable $to): array
    {
        if (! self::canSync($website)) {
            throw new SearchConsoleException('This website is not ready for sync. Check that it is active and connected.');
        }

        $property = $website->googleConnection->property_uri;
        $counts = ['daily' => 0, 'queries' => 0, 'pages' => 0];

        for ($start = $from; $start->lte($to); $start = $start->addDays(self::CHUNK_DAYS)) {
            $end = $start->addDays(self::CHUNK_DAYS - 1)->min($to);

            // Daily totals alag request se; query ya page rows jodkar nahi
            $daily = $this->fetch($property, $start, $end, ['date']);
            $queries = $this->fetch($property, $start, $end, ['date', 'query'],
                (int) config('services.search_console.query_limit', 500));
            $pages = $this->fetch($property, $start, $end, ['date', 'page'],
                (int) config('services.search_console.page_limit', 1000));

            DB::transaction(function () use ($website, $daily, $queries, $pages, &$counts) {
                $counts['daily'] += $this->saveDaily($website, $daily);
                $counts['queries'] += $this->saveDimension($website, 'query_metrics', 'query', $queries);
                $counts['pages'] += $this->saveDimension($website, 'page_metrics', 'page_url', $pages);
            });
        }

        return $counts;
    }

    /**
     * startRow se saare pages lata hai. $perDay diya ho to har din ki sirf top rows rakhta hai.
     *
     * @return array<string, array> date => rows
     */
    private function fetch(string $property, CarbonImmutable $from, CarbonImmutable $to, array $dimensions, ?int $perDay = null): array
    {
        $size = (int) config('services.search_console.page_size', 25000);
        $byDate = [];

        for ($page = 0; $page < self::MAX_API_PAGES; $page++) {
            $rows = $this->client->searchAnalytics($property, $from, $to, $dimensions, $size, $page * $size);

            foreach ($rows as $row) {
                $byDate[$row['keys'][0]][] = $row;
            }

            if ($perDay !== null) {
                foreach ($byDate as $date => $items) {
                    usort($items, fn ($a, $b) => [$b['clicks'], $b['impressions']] <=> [$a['clicks'], $a['impressions']]);
                    $byDate[$date] = array_slice($items, 0, $perDay);
                }
            }

            if (count($rows) < $size) {
                return $byDate;
            }
        }

        throw new SearchConsoleException('Too many result pages from Google. Try a shorter date range.');
    }

    private function values(Website $website, string $date, array $row): array
    {
        return [
            'website_id' => $website->id,
            'metric_date' => $date,
            'clicks' => $row['clicks'],
            'impressions' => $row['impressions'],
            'ctr' => $row['ctr'],
            'average_position' => $row['position'],
        ];
    }

    private function saveDaily(Website $website, array $byDate): int
    {
        $records = [];

        foreach ($byDate as $date => $rows) {
            $records[] = $this->values($website, $date, $rows[0]);
        }

        if ($records) {
            DB::table('daily_metrics')->upsert($records, ['website_id', 'metric_date'],
                ['clicks', 'impressions', 'ctr', 'average_position']);
        }

        return count($records);
    }

    private function saveDimension(Website $website, string $table, string $column, array $byDate): int
    {
        $saved = 0;

        foreach ($byDate as $date => $rows) {
            $records = [];

            foreach ($rows as $row) {
                $records[$row['keys'][1]] = $this->values($website, $date, $row) + [$column => $row['keys'][1]];
            }

            foreach (array_chunk(array_values($records), 500) as $chunk) {
                DB::table($table)->upsert($chunk, ['website_id', 'metric_date', $column.'_hash'],
                    ['clicks', 'impressions', 'ctr', 'average_position']);
            }

            // Jo rows ab top list mein nahi, unhe usi din se hatate hain (limit bani rahe).
            // Sirf un dino ke liye jinka data Google ne abhi diya hai.
            DB::table($table)
                ->where('website_id', $website->id)
                ->where('metric_date', $date)
                ->whereNotIn($column.'_hash', array_map(fn ($record) => md5($record[$column]), array_values($records)))
                ->delete();

            $saved += count($records);
        }

        return $saved;
    }
}
