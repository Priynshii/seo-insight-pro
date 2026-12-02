<?php

namespace App\Services\Analytics;

use App\Models\Website;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use LogicException;

/**
 * Simulated data. Memory mein banta hai, database mein kabhi save nahi hota.
 * Same website aur date ke liye hamesha same numbers.
 *
 * Website ke naam ya address ke hisaab se ek "niche" (store, local, learn, tool) chuna jata hai.
 * Har niche ke apne queries, pages, traffic ka size, weekend ka asar aur growth hoti hai.
 */
class DemoDataProvider implements DataProvider
{
    private const HISTORY_DAYS = 486;

    // Query/page: [impressions ka share, average position]. Shares ka total 1 se kam hai,
    // kyunki real GSC mein bhi sab queries nahi milti.
    private const PROFILES = [
        'tool' => [
            'impressions' => 900, 'ctr' => 0.030, 'weekend' => 0.70, 'growth' => 0.0007, 'position' => 12.5,
            'queries' => [
                'seo analytics tool' => [0.10, 6.2], 'website traffic checker' => [0.09, 4.9], 'keyword position tracker' => [0.08, 13.3],
                'how to improve seo' => [0.07, 9.1], 'search performance report' => [0.06, 9.4], 'free seo audit' => [0.06, 16.9],
                'click through rate meaning' => [0.05, 14.2], 'seo dashboard' => [0.05, 17.1], 'track google ranking' => [0.04, 11.8],
                'seo tips for beginners' => [0.04, 3.1], 'organic traffic growth' => [0.03, 15.4], 'meta description length' => [0.03, 7.9],
                'seo reporting software' => [0.03, 12.2], 'google search console alternative' => [0.02, 18.6],
            ],
            'pages' => [
                '' => [0.30, 6.0], 'features' => [0.16, 8.5], 'pricing' => [0.12, 11.0], 'blog/seo-basics' => [0.10, 9.8],
                'blog/improve-ctr' => [0.08, 12.9], 'blog/keyword-research' => [0.07, 10.2], 'integrations' => [0.04, 14.0],
                'about' => [0.03, 12.1], 'contact' => [0.02, 10.4],
            ],
        ],
        'store' => [
            'impressions' => 1800, 'ctr' => 0.022, 'weekend' => 1.12, 'growth' => 0.0009, 'position' => 11.0,
            'queries' => [
                'running shoes for men' => [0.09, 7.4], 'buy running shoes online' => [0.07, 9.8], 'best sports shoes under 3000' => [0.07, 6.1],
                'white sneakers women' => [0.06, 8.7], 'trail running shoes' => [0.05, 12.3], 'cheap gym shoes' => [0.05, 15.6],
                'sports shoes sale' => [0.05, 5.4], 'lightweight walking shoes' => [0.04, 10.9], 'shoe size chart india' => [0.04, 4.2],
                'how to clean white sneakers' => [0.03, 6.8], 'running shoes return policy' => [0.03, 2.4], 'kids school shoes' => [0.03, 13.7],
                'best running shoes for flat feet' => [0.03, 16.9], 'sneaker store near me' => [0.02, 19.2],
            ],
            'pages' => [
                '' => [0.24, 5.2], 'collections/running-shoes' => [0.18, 7.9], 'collections/sneakers' => [0.14, 9.3], 'collections/sale' => [0.11, 6.6],
                'collections/kids' => [0.07, 12.8], 'blog/size-guide' => [0.07, 4.9], 'blog/clean-sneakers' => [0.05, 7.1],
                'pages/returns' => [0.03, 3.8], 'pages/contact' => [0.02, 11.5],
            ],
        ],
        'local' => [
            'impressions' => 650, 'ctr' => 0.055, 'weekend' => 1.28, 'growth' => 0.0005, 'position' => 6.5,
            'queries' => [
                'cafe near me' => [0.12, 4.1], 'best coffee in the city' => [0.08, 6.8], 'breakfast cafe open now' => [0.07, 5.2],
                'cafe aroma menu' => [0.07, 1.4], 'cafe aroma timings' => [0.05, 1.2], 'cold coffee near me' => [0.06, 7.9],
                'birthday party cafe' => [0.04, 11.3], 'work friendly cafe with wifi' => [0.05, 8.6], 'brunch places weekend' => [0.04, 12.1],
                'cafe aroma reservation' => [0.03, 1.6], 'vegan cafe options' => [0.03, 14.4], 'live music cafe' => [0.03, 16.2],
                'cheap cafes for students' => [0.02, 18.1], 'pastry shop near me' => [0.02, 9.7],
            ],
            'pages' => [
                '' => [0.38, 3.8], 'menu' => [0.22, 4.6], 'reservations' => [0.10, 5.9], 'events' => [0.07, 10.4],
                'gallery' => [0.05, 12.0], 'about' => [0.04, 8.8], 'contact' => [0.06, 4.1],
            ],
        ],
        'learn' => [
            'impressions' => 2500, 'ctr' => 0.018, 'weekend' => 0.88, 'growth' => 0.0011, 'position' => 13.5,
            'queries' => [
                'python for beginners' => [0.09, 8.8], 'learn python in 30 days' => [0.07, 11.2], 'python list vs tuple' => [0.06, 5.7],
                'what is a python dictionary' => [0.06, 7.3], 'python interview questions' => [0.06, 14.6], 'pandas dataframe tutorial' => [0.05, 12.9],
                'python projects for beginners' => [0.05, 9.4], 'how to install python on windows' => [0.04, 3.6], 'python for loop examples' => [0.04, 6.1],
                'free python course' => [0.04, 16.8], 'python vs java' => [0.03, 18.3], 'python roadmap 2026' => [0.03, 10.1],
                'best python books' => [0.03, 13.4], 'python cheat sheet pdf' => [0.02, 15.7],
            ],
            'pages' => [
                '' => [0.14, 7.0], 'python/beginners-guide' => [0.17, 8.2], 'python/lists-and-tuples' => [0.12, 5.9], 'python/dictionaries' => [0.10, 7.4],
                'projects/beginner-ideas' => [0.09, 9.3], 'interview/python-questions' => [0.09, 13.1], 'tutorials/pandas' => [0.07, 11.8],
                'resources/cheat-sheets' => [0.05, 14.6], 'about' => [0.02, 15.0],
            ],
        ],
    ];

    private const KEYWORDS = [
        'store' => ['store', 'shop', 'mart', 'boutique', 'shoes', 'fashion', 'cloth'],
        'local' => ['cafe', 'restaurant', 'bakery', 'salon', 'clinic'],
        'learn' => ['learn', 'academy', 'blog', 'school', 'course', 'tutorial'],
        'tool' => ['tool', 'saas', 'software', 'desk', 'analytics'],
    ];

    // Click share ka kitna hissa top queries/pages ko dikhta hai (baaki "anonymized" mana jaata hai)
    private const VISIBLE_CLICKS = 0.88;

    public function daily(Website $website, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $this->guard($website);

        return $this->dates($from, $to)->map(fn (string $date) => $this->day($website, $date));
    }

    public function topQueries(Website $website, CarbonImmutable $from, CarbonImmutable $to, int $limit = 10): Collection
    {
        return $this->top($website, $from, $to, 'queries', '', $limit);
    }

    public function topPages(Website $website, CarbonImmutable $from, CarbonImmutable $to, int $limit = 10): Collection
    {
        return $this->top($website, $from, $to, 'pages', rtrim($website->url, '/').'/', $limit);
    }

    public function latestDate(Website $website): ?CarbonImmutable
    {
        $this->guard($website);

        return CarbonImmutable::today()->subDay();
    }

    private function profile(Website $website): array
    {
        $text = strtolower($website->name.' '.$website->url);

        foreach (self::KEYWORDS as $niche => $words) {
            foreach ($words as $word) {
                if (str_contains($text, $word)) {
                    return self::PROFILES[$niche];
                }
            }
        }

        return array_values(self::PROFILES)[crc32($website->url) % count(self::PROFILES)];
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
        $profile = $this->profile($website);
        $day = CarbonImmutable::parse($date);
        // Fixed tareekh se ginti, taaki kisi din ka number aaj ki tareekh badalne par na badle
        $index = (int) CarbonImmutable::parse('2025-01-01')->diffInDays($day);

        $size = 0.85 + 0.3 * $this->noise("$website->id|scale");
        $weekend = $day->isWeekend() ? $profile['weekend'] : 1.0;
        $season = 1 + 0.12 * sin($day->dayOfYear / 20);
        $growth = 1 + $profile['growth'] * $index;
        // Har website ki chhoti girawat (~18 din, har 90 din mein) alag samay par aati hai
        $dip = ($index + (int) floor(90 * $this->noise("$website->id|dip"))) % 90 >= 72 ? 0.8 : 1.0;

        $impressions = max(1, (int) round($profile['impressions'] * $size * $weekend * $season * $growth * $dip
            * (0.88 + 0.24 * $this->noise("$website->id|$date|i"))));
        $clicks = (int) round($impressions * $profile['ctr'] * (0.85 + 0.3 * $this->noise("$website->id|$date|c")));
        $position = max(1.0, $profile['position'] - 2.5 * min($index / 700, 1) + 1.6 * $this->noise("$website->id|$date|p"));

        return [
            'date' => $date,
            'clicks' => $clicks,
            'impressions' => $impressions,
            'ctr' => $clicks / $impressions,
            'position' => round($position, 2),
        ];
    }

    private function top(Website $website, CarbonImmutable $from, CarbonImmutable $to, string $kind, string $prefix, int $limit): Collection
    {
        $days = $this->daily($website, $from, $to);

        if ($days->isEmpty()) {
            return collect();
        }

        $totalClicks = $days->sum('clicks');
        $totalImpressions = $days->sum('impressions');
        $rows = [];

        foreach ($this->profile($website)[$kind] as $name => [$share, $position]) {
            $position = max(1.0, round($position + ($this->noise("$website->id|$name|pos") - 0.5) * 1.4, 2));

            // Behtar position par zyada CTR: weight = impressions share x CTR curve
            $rows[$name] = [
                'share' => $share,
                'position' => $position,
                'weight' => $share * $this->ctrCurve($position) * (0.85 + 0.3 * $this->noise("$website->id|$name|w")),
            ];
        }

        $weights = array_sum(array_column($rows, 'weight'));

        return collect($rows)->map(function (array $row, string $name) use ($totalClicks, $totalImpressions, $weights, $prefix) {
            $impressions = (int) floor($totalImpressions * $row['share']);
            $clicks = min($impressions, (int) floor($totalClicks * self::VISIBLE_CLICKS * $row['weight'] / $weights));

            return [
                'label' => $prefix.$name,
                'clicks' => $clicks,
                'impressions' => $impressions,
                'ctr' => $impressions > 0 ? $clicks / $impressions : null,
                'position' => $row['position'],
            ];
        })->sortByDesc('clicks')->take($limit)->values();
    }

    /** Position 1 par lagbhag 32% CTR, position 10 par lagbhag 2.5%, 20 par lagbhag 1.2% */
    private function ctrCurve(float $position): float
    {
        return 0.32 * $position ** -1.1;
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
