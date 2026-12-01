<?php

namespace App\Services\Analytics;

use App\Models\Website;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Dashboard ka data source. CTR hamesha fraction hai (0.05 = 5%).
 */
interface DataProvider
{
    /** Rows: date (Y-m-d), clicks, impressions, ctr, position. Bina data wale din list mein nahi hote. */
    public function daily(Website $website, CarbonImmutable $from, CarbonImmutable $to): Collection;

    /** Rows: label, clicks, impressions, ctr, position */
    public function topQueries(Website $website, CarbonImmutable $from, CarbonImmutable $to, int $limit = 10): Collection;

    /** Rows: label, clicks, impressions, ctr, position */
    public function topPages(Website $website, CarbonImmutable $from, CarbonImmutable $to, int $limit = 10): Collection;

    public function latestDate(Website $website): ?CarbonImmutable;
}
