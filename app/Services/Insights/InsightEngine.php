<?php

namespace App\Services\Insights;

/**
 * Simple rules se insights (AI nahi). Har number app ke diye data se aata hai.
 */
class InsightEngine
{
    private const MIN_IMPRESSIONS = 100;

    private const BIG_CHANGE = 10; // percent

    /**
     * @param array $current  Summary::totals()
     * @param array $previous Summary::totals()
     * @param array $changes  Summary::changes()
     * @param array $queries  rows: label, clicks, impressions, ctr, position
     * @return array{simulated: bool, summary: string[], suggestions: array<int, array{title: string, detail: string}>}
     */
    public function build(bool $simulated, array $current, array $previous, array $changes, array $queries): array
    {
        $result = ['simulated' => $simulated, 'summary' => [], 'suggestions' => []];

        if ($current['days'] === 0) {
            $result['summary'][] = 'Not enough data to create insights for this period.';

            return $result;
        }

        $result['summary'][] = sprintf('%s clicks from %s impressions across %d days with data.',
            number_format($current['clicks']), number_format($current['impressions']), $current['days']);

        // Adhoore data ki tulna galat nateeje de sakti hai
        $comparable = $previous['days'] === $current['days'];

        if (! $comparable) {
            $result['summary'][] = 'Change against the previous period is not assessed because the two periods have a different number of days with data.';
        } else {
            foreach (['clicks' => 'Clicks', 'impressions' => 'Impressions'] as $key => $label) {
                if ($changes[$key] === null) {
                    continue;
                }

                $change = round($changes[$key], 1);
                $result['summary'][] = abs($change) < self::BIG_CHANGE
                    ? sprintf('%s changed by %+.1f%% compared with the previous period (less than %d%%).', $label, $change, self::BIG_CHANGE)
                    : sprintf('%s %s by %.1f%% compared with the previous period.', $label, $change > 0 ? 'rose' : 'fell', abs($change));
            }
        }

        $suggestions = [];
        $popular = array_values(array_filter($queries, fn ($q) => $q['impressions'] >= self::MIN_IMPRESSIONS && $q['position'] !== null));
        usort($popular, fn ($a, $b) => $b['impressions'] <=> $a['impressions']);

        // 1. Zyada impressions, kam CTR (is period ke overall CTR se 20% ya zyada neeche)
        $lowCtr = $current['ctr'] === null ? [] : array_slice(array_values(array_filter($popular,
            fn ($q) => $q['position'] <= 20 && $q['ctr'] < $current['ctr'] * 0.8)), 0, 3);

        if ($lowCtr) {
            $suggestions[] = [
                'type' => 'low_ctr', 'queries' => array_column($lowCtr, 'label'),
                'title' => 'Review titles and descriptions for low-CTR queries',
                'detail' => $this->describe($lowCtr).sprintf(' Overall CTR is %.2f%%. Check that the page title and meta description match what the searcher wants.', $current['ctr'] * 100),
            ];
        }

        // 2. Position 8 se 20 (pehli list ki queries dobara nahi)
        $used = array_column($lowCtr, 'label');
        $near = array_slice(array_values(array_filter($popular,
            fn ($q) => $q['position'] >= 8 && $q['position'] <= 20 && ! in_array($q['label'], $used, true))), 0, 3);

        if ($near) {
            $suggestions[] = [
                'type' => 'near_page_one', 'queries' => array_column($near, 'label'),
                'title' => 'Strengthen content for queries ranking between positions 8 and 20',
                'detail' => $this->describe($near).' Improve the matching pages and add relevant internal links to them.',
            ];
        }

        if ($comparable && $changes['clicks'] !== null && $changes['clicks'] <= -self::BIG_CHANGE) {
            $suggestions[] = [
                'type' => 'click_drop',
                'title' => 'Investigate the drop in clicks',
                'detail' => 'Compare top pages and queries between the two periods, and check whether any important page changed or stopped loading.',
            ];
        }

        // Kam se kam 2 suggestions; general tip saaf label ke saath
        if (count($suggestions) < 2) {
            $suggestions[] = [
                'type' => 'general',
                'title' => 'General tip (not based on a detected issue)',
                'detail' => 'Check that important pages have unique, descriptive titles and are linked from other pages on the site.',
            ];
        }

        $result['suggestions'] = array_slice($suggestions, 0, 3);

        return $result;
    }

    private function describe(array $queries): string
    {
        return implode(' ', array_map(fn ($q) => sprintf('"%s": %s impressions, CTR %.2f%%, position %.1f.',
            $q['label'], number_format($q['impressions']), $q['ctr'] * 100, $q['position']), $queries));
    }
}
