<?php

namespace App\Http\Controllers;

use App\Models\Website;
use App\Services\Analytics\DataProviderFactory;
use App\Services\Analytics\ReportFilters;
use App\Services\Analytics\Summary;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __invoke(Request $request, DataProviderFactory $factory): View
    {
        $input = $request->validate(ReportFilters::rules());

        $user = $request->user();

        // Selector mein client ko sirf apni websites
        $websites = ($user->isAdmin() ? Website::query() : $user->websites())->orderBy('name')->get();

        $website = isset($input['website']) ? Website::findOrFail($input['website']) : $websites->first();

        if (! $website) {
            return view('analytics.empty');
        }

        Gate::authorize('view', $website);

        $provider = $factory->for($website);
        [$range, $from, $to] = ReportFilters::period($request, $provider, $website);
        $length = (int) $from->diffInDays($to) + 1;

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

        $changes = Summary::changes($current, $previous);
        $insights = (new \App\Services\Insights\InsightEngine)->build($website->isDemo(), $current, $previous,
            $changes, $provider->topQueries($website, $from, $to, 1000)->all());

        return view('analytics.show', [
            'insights' => $insights,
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
            'changes' => $changes,
            'chart' => $chart,
            'queries' => $provider->topQueries($website, $from, $to),
            'pages' => $provider->topPages($website, $from, $to),
        ]);
    }
}
