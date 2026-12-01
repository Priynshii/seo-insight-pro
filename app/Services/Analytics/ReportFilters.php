<?php

namespace App\Services\Analytics;

use App\Models\Website;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReportFilters
{
    private const MAX_DAYS = 486;

    public static function rules(): array
    {
        return [
            'website' => ['nullable', 'integer', 'min:1'],
            'range' => ['nullable', 'in:7,28,90,custom'],
            'from' => ['nullable', 'required_if:range,custom', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:range,custom', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:today'],
        ];
    }

    /** @return array{0: string, 1: CarbonImmutable, 2: CarbonImmutable} range, from, to */
    public static function period(Request $request, DataProvider $provider, Website $website): array
    {
        $range = (string) $request->input('range', '28');
        $range = $range === '' ? '28' : $range;

        if ($range === 'custom') {
            $from = CarbonImmutable::parse($request->input('from'));
            $to = CarbonImmutable::parse($request->input('to'));
        } else {
            $to = $provider->latestDate($website) ?? CarbonImmutable::today()->subDay();
            $from = $to->subDays((int) $range - 1);
        }

        if ((int) $from->diffInDays($to) + 1 > self::MAX_DAYS) {
            throw ValidationException::withMessages(['from' => 'Choose a range of '.self::MAX_DAYS.' days or less.']);
        }

        return [$range, $from, $to];
    }
}
