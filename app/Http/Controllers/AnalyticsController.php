<?php

namespace App\Http\Controllers;

use App\Models\Website;
use App\Services\Analytics\DataProviderFactory;
use App\Services\Analytics\Summary;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    private const MAX_DAYS = 486;

    public function __invoke(Request $request, DataProviderFactory $factory): View
    {
        $input = $request->validate([
            'website' => ['nullable', 'integer', 'min:1'],
            'range' => ['nullable', 'in:7,28,90,custom'],
            'from' => ['nullable', 'required_if:range,custom', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:range,custom', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:today'],
        ]);

        $user = $request->user();

        // Selector mein client ko sirf apni websites
        $websites = ($user->isAdmin() ? Website::query() : $user->websites())->orderBy('name')->get();

        $website = isset($input['website']) ? Website::findOrFail($input['website']) : $websites->first();

        if (! $website) {
            return view('analytics.empty');
        }

        Gate::authorize('view', $website);

        $provider = $factory->for($website);
        $range = $input['range'] ?? '28';

        if ($range === 'custom') {
            $from = CarbonImmutable::parse($input['from']);
            $to = CarbonImmutable::parse($input['to']);
        } else {
            $to = $provider->latestDate($website) ?? CarbonImmutable::today()->subDay();
            $from = $to->subDays((int) $range - 1);
        }

        $length = (int) $from->diffInDays($to) + 1;

        if ($length > self::MAX_DAYS) {
            throw ValidationException::withMessages(['from' => 'Choose a range of '.self::MAX_DAYS.' days or less.']);
        }

        $previousTo = $from->subDay();
        $previousFrom = $previousTo->subDays($length - 1);

        $days = $provider->daily($website, $from, $to);
        $current = Summary::totals($days);
        $previous = Summary::totals($provider->daily($website, $previousFrom, $previousTo));

        // Chart: jis din data nahi, wahan gap (null), zero nahi
        $byDate = $days->keyBy('date');
        $chart = ['labels' => [], 'clicks' => [], 'impressions' => []];

        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $row = $byDate->get($day->toDateString());
            $chart['labels'][] = $day->format('d M');
            $chart['clicks'][] = $row['clicks'] ?? null;
            $chart['impressions'][] = $row['impressions'] ?? null;
        }

        return view('analytics.show', [
            'websites' => $websites,
            'website' => $website,
            'range' => $range,
            'from' => $from,
            'to' => $to,
            'length' => $length,
            'previousFrom' => $previousFrom,
            'previousTo' => $previousTo,
            'current' => $current,
            'previous' => $previous,
            'changes' => Summary::changes($current, $previous),
            'chart' => $chart,
            'queries' => $provider->topQueries($website, $from, $to),
            'pages' => $provider->topPages($website, $from, $to),
        ]);
    }
}
