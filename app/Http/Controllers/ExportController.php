<?php

namespace App\Http\Controllers;

use App\Models\Website;
use App\Services\Analytics\Csv;
use App\Services\Analytics\DataProviderFactory;
use App\Services\Analytics\ReportFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    private const ROW_LIMIT = 1000;

    public function __invoke(Request $request, DataProviderFactory $factory): StreamedResponse
    {
        $input = $request->validate([
            'type' => ['required', 'in:daily,queries,pages'],
        ] + ['website' => ['required', 'integer', 'min:1']] + ReportFilters::rules());

        $website = Website::findOrFail($input['website']);
        Gate::authorize('view', $website);

        $provider = $factory->for($website);
        [, $from, $to] = ReportFilters::period($request, $provider, $website);
        $type = $input['type'];

        $rows = match ($type) {
            'daily' => $provider->daily($website, $from, $to),
            'queries' => $provider->topQueries($website, $from, $to, self::ROW_LIMIT),
            'pages' => $provider->topPages($website, $from, $to, self::ROW_LIMIT),
        };

        // Har row mein source likha hai, taaki file share hone par bhi pata rahe
        $source = $website->isDemo() ? 'SIMULATED DATA' : 'Google Search Console';
        $first = ['daily' => 'Date', 'queries' => 'Query', 'pages' => 'Page'][$type];

        $name = implode('_', array_filter([
            Str::slug($website->name) ?: 'website',
            $type,
            $from->toDateString(),
            $to->toDateString(),
            $website->isDemo() ? 'SIMULATED' : null,
        ])).'.csv';

        return response()->streamDownload(function () use ($rows, $type, $first, $source, $from, $to) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel ke liye UTF-8

            Csv::write($out, [$first, 'Clicks', 'Impressions', 'CTR (%)', 'Average position', 'Period start', 'Period end', 'Data source']);

            foreach ($rows as $row) {
                Csv::write($out, [
                    $row[$type === 'daily' ? 'date' : 'label'],
                    $row['clicks'],
                    $row['impressions'],
                    $row['ctr'] === null ? '' : round($row['ctr'] * 100, 2),
                    $row['position'] === null ? '' : round($row['position'], 2),
                    $from->toDateString(),
                    $to->toDateString(),
                    $source,
                ]);
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
