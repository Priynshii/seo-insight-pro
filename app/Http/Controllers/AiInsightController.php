<?php

namespace App\Http\Controllers;

use App\Models\Website;
use App\Services\Analytics\DataProviderFactory;
use App\Services\Analytics\ReportFilters;
use App\Services\Analytics\Summary;
use App\Services\Insights\AiInsightException;
use App\Services\Insights\AiInsightWriter;
use App\Services\Insights\InsightEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AiInsightController extends Controller
{
    public function __invoke(Request $request, DataProviderFactory $factory): RedirectResponse
    {
        $input = $request->validate(['website' => ['required', 'integer', 'min:1']] + ReportFilters::rules());

        $website = Website::findOrFail($input['website']);
        Gate::authorize('view', $website);

        $provider = $factory->for($website);
        [, $from, $to] = ReportFilters::period($request, $provider, $website);

        $back = redirect()->route('analytics', [
            'website' => $website->id, 'range' => 'custom',
            'from' => $from->toDateString(), 'to' => $to->toDateString(),
        ]);

        $current = Summary::totals($provider->daily($website, $from, $to));

        if ($current['days'] === 0) {
            return $back->with('ai_error', 'There is no data for this period, so AI was not asked.');
        }

        $previousTo = $from->subDay();
        $previousFrom = $previousTo->subDays((int) $from->diffInDays($to));
        $previous = Summary::totals($provider->daily($website, $previousFrom, $previousTo));
        $queries = $provider->topQueries($website, $from, $to, 1000)->all();

        $insights = (new InsightEngine)->build($website->isDemo(), $current, $previous,
            Summary::changes($current, $previous), $queries);

        $writer = new AiInsightWriter(
            (string) config('services.ollama.url'),
            (string) config('services.ollama.model'),
            (int) config('services.ollama.timeout'),
        );

        // CPU par AI ko time lag sakta hai
        set_time_limit(330);

        try {
            return $back->with('ai', $writer->write(AiInsightWriter::facts($current, $insights, $queries)));
        } catch (AiInsightException $e) {
            return $back->with('ai_error', $e->getMessage());
        }
    }
}
