<?php

namespace App\Services\Analytics;

use Illuminate\Support\Collection;

class Summary
{
    /** Data na ho to values null rehti hain, nakli 0 nahi. */
    public static function totals(Collection $days): array
    {
        if ($days->isEmpty()) {
            return ['clicks' => null, 'impressions' => null, 'ctr' => null, 'position' => null, 'days' => 0];
        }

        $clicks = (int) $days->sum('clicks');
        $impressions = (int) $days->sum('impressions');

        return [
            'clicks' => $clicks,
            'impressions' => $impressions,
            'ctr' => $impressions > 0 ? $clicks / $impressions : null,
            // Average position impressions ke hisaab se weighted
            'position' => $impressions > 0
                ? $days->sum(fn ($day) => $day['position'] * $day['impressions']) / $impressions
                : null,
            'days' => $days->count(),
        ];
    }

    /** clicks/impressions: percent change. ctr: percentage points. position: difference. */
    public static function changes(array $current, array $previous): array
    {
        $percent = fn ($now, $before) => $now === null || ! $before ? null : ($now - $before) / $before * 100;
        $difference = fn ($now, $before) => $now === null || $before === null ? null : $now - $before;
        $ctr = $difference($current['ctr'], $previous['ctr']);

        return [
            'clicks' => $percent($current['clicks'], $previous['clicks']),
            'impressions' => $percent($current['impressions'], $previous['impressions']),
            'ctr' => $ctr === null ? null : $ctr * 100,
            'position' => $difference($current['position'], $previous['position']),
        ];
    }
}
