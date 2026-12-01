<?php

namespace App\Services\Analytics;

use App\Models\Website;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use LogicException;

/** Real (Google Search Console) websites: sirf database mein import hua data. */
class StoredDataProvider implements DataProvider
{
    public function daily(Website $website, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $this->guard($website);

        return $website->dailyMetrics()
            ->whereBetween('metric_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('metric_date')
            ->get()
            ->map(fn ($row) => [
                'date' => $row->metric_date->toDateString(),
                'clicks' => $row->clicks,
                'impressions' => $row->impressions,
                'ctr' => $row->ctr,
                'position' => $row->average_position,
            ])
            ->toBase();
    }

    public function topQueries(Website $website, CarbonImmutable $from, CarbonImmutable $to, int $limit = 10): Collection
    {
        $this->guard($website);

        return $this->top($website->queryMetrics(), 'query', $from, $to, $limit);
    }

    public function topPages(Website $website, CarbonImmutable $from, CarbonImmutable $to, int $limit = 10): Collection
    {
        $this->guard($website);

        return $this->top($website->pageMetrics(), 'page_url', $from, $to, $limit);
    }

    public function latestDate(Website $website): ?CarbonImmutable
    {
        $this->guard($website);

        $date = $website->dailyMetrics()->max('metric_date');

        return $date ? CarbonImmutable::parse($date) : null;
    }

    private function top(HasMany $relation, string $column, CarbonImmutable $from, CarbonImmutable $to, int $limit): Collection
    {
        // $column sirf is class ke andar se aata hai, user input se nahi
        return $relation->toBase()
            ->selectRaw("$column as label, SUM(clicks) as clicks, SUM(impressions) as impressions, SUM(average_position * impressions) / NULLIF(SUM(impressions), 0) as position")
            ->whereBetween('metric_date', [$from->toDateString(), $to->toDateString()])
            ->groupBy($column)
            ->orderByDesc('clicks')
            ->orderByDesc('impressions')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'label' => $row->label,
                'clicks' => (int) $row->clicks,
                'impressions' => (int) $row->impressions,
                'ctr' => $row->impressions > 0 ? $row->clicks / $row->impressions : null,
                'position' => $row->position === null ? null : (float) $row->position,
            ]);
    }

    private function guard(Website $website): void
    {
        if ($website->isDemo()) {
            throw new LogicException('StoredDataProvider is only for real data websites.');
        }
    }
}
