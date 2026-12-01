<?php

namespace App\Services\Analytics;

use App\Models\Website;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use LogicException;

/**
 * Simulated data. Memory mein banta hai, database mein kabhi save nahi hota.
 * Same website aur date ke liye hamesha same numbers.
 */
class DemoDataProvider implements DataProvider
{
    private const HISTORY_DAYS = 486;

    // Shares ka total 1 se kam hai: real GSC mein bhi sab queries nahi milti
    private const QUERIES = [
        'seo analytics tool' => 0.14, 'website traffic checker' => 0.11, 'keyword position tracker' => 0.09,
        'how to improve seo' => 0.08, 'search performance report' => 0.07, 'free seo audit' => 0.06,
        'click through rate meaning' => 0.05, 'seo dashboard' => 0.04, 'track google ranking' => 0.03,
        'seo tips for beginners' => 0.03, 'organic traffic growth' => 0.02, 'meta description length' => 0.02,
    ];

    private const PAGES = [
        '' => 0.34, 'features' => 0.18, 'pricing' => 0.13, 'blog/seo-basics' => 0.11, 'blog/improve-ctr' => 0.08,
        'blog/keyword-research' => 0.06, 'about' => 0.03, 'contact' => 0.02,
    ];

    public function daily(Website $website, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $this->guard($website);

        return $this->dates($from, $to)->map(fn (string $date) => $this->day($website, $date));
    }

    public function topQueries(Website $website, CarbonImmutable $from, CarbonImmutable $to, int $limit = 10): Collection
    {
        return $this->top($website, $from, $to, self::QUERIES, '', $limit);
    }

    public function topPages(Website $website, CarbonImmutable $from, CarbonImmutable $to, int $limit = 10): Collection
    {
        return $this->top($website, $from, $to, self::PAGES, rtrim($website->url, '/').'/', $limit);
    }

    public function latestDate(Website $website): ?CarbonImmutable
    {
        $this->guard($website);

        return CarbonImmutable::today()->subDay();
    }

    private function dates(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $first = CarbonImmutable::today()->subDays(self::HISTORY_DAYS);
        $last = CarbonImmutable::today()->subDay();
        $dates = collect();

        for ($day = $from->max($first); $day->lte($to->min($last)); $day = $day->addDay()) {
            $dates->push($day->toDateString());
        }

        return $dates;
    }

    private function day(Website $website, string $date): array
    {
        $day = CarbonImmutable::parse($date);
        $base = 600 + $website->id % 7 * 150;
        $weekend = $day->isWeekend() ? 0.7 : 1.0;
        $season = 1 + 0.15 * sin($day->dayOfYear / 20);

        $impressions = (int) round($base * $weekend * $season * (0.85 + 0.3 * $this->noise("$website->id|$date|i")));
        $clicks = (int) round($impressions * (0.025 + 0.02 * $this->noise("$website->id|$date|c")));

        return [
            'date' => $date,
            'clicks' => $clicks,
            'impressions' => $impressions,
            'ctr' => $impressions > 0 ? $clicks / $impressions : 0.0,
            'position' => round(9 + 6 * $this->noise("$website->id|$date|p"), 2),
        ];
    }

    private function top(Website $website, CarbonImmutable $from, CarbonImmutable $to, array $items, string $prefix, int $limit): Collection
    {
        $days = $this->daily($website, $from, $to);

        if ($days->isEmpty()) {
            return collect();
        }

        return collect($items)->map(function (float $share, string $name) use ($website, $days, $prefix) {
            $clicks = (int) floor($days->sum("clicks") * $share * (0.5 + 0.6 * $this->noise("$website->id|$name|ctr")));
            $impressions = (int) floor($days->sum("impressions") * $share);

            return [
                'label' => $prefix.$name,
                'clicks' => $clicks,
                'impressions' => $impressions,
                'ctr' => $impressions > 0 ? $clicks / $impressions : null,
                'position' => round(3 + 15 * $this->noise("$website->id|$name"), 2),
            ];
        })->sortByDesc('clicks')->take($limit)->values();
    }

    private function noise(string $key): float
    {
        return (crc32($key) % 1000) / 1000;
    }

    private function guard(Website $website): void
    {
        if (! $website->isDemo()) {
            throw new LogicException('Demo data is only allowed for demo websites.');
        }
    }
}
