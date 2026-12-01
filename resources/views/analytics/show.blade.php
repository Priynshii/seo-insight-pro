@extends('layouts.app')

@section('title', 'Analytics')

@section('content')
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">{{ $website->name }}</h1>
        <div class="text-secondary small text-break">{{ $website->url }}</div>
    </div>
    @if ($website->isDemo())
        <span class="badge text-bg-warning fs-6">SIMULATED DATA</span>
    @else
        <span class="badge text-bg-primary fs-6">Google Search Console source</span>
    @endif
</div>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<form method="GET" action="{{ route('analytics') }}" class="card panel mb-3">
    <div class="card-body row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label for="website" class="form-label small mb-1">Website</label>
            <select id="website" name="website" class="form-select">
                @foreach ($websites as $option)
                    <option value="{{ $option->id }}" @selected($option->is($website))>{{ $option->name }}{{ $option->isDemo() ? ' (demo)' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-2">
            <label for="range" class="form-label small mb-1">Date range</label>
            <select id="range" name="range" class="form-select">
                @foreach (['7' => 'Last 7 days', '28' => 'Last 28 days', '90' => 'Last 90 days', 'custom' => 'Custom'] as $value => $label)
                    <option value="{{ $value }}" @selected((string) $value === $range)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="from" class="form-label small mb-1">From</label>
            <input id="from" type="date" name="from" value="{{ $from->toDateString() }}" class="form-control">
        </div>
        <div class="col-6 col-md-2">
            <label for="to" class="form-label small mb-1">To</label>
            <input id="to" type="date" name="to" value="{{ $to->toDateString() }}" class="form-control">
        </div>
        <div class="col-12 col-md-2">
            <button class="btn btn-primary w-100">Apply</button>
        </div>
    </div>
</form>

<p class="text-secondary small">
    {{ $from->format('d M Y') }} to {{ $to->format('d M Y') }}, compared with
    {{ $previousFrom->format('d M Y') }} to {{ $previousTo->format('d M Y') }}.
    Days with data: {{ $current['days'] }} of {{ $length }} (previous: {{ $previous['days'] }} of {{ $length }}).
</p>

@if ($current['days'] === 0)
    <div class="alert alert-info">
        @if ($website->isDemo())
            No simulated data exists for this period.
        @else
            No data. Nothing from Google Search Console has been imported for this period.
        @endif
    </div>
@endif

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <span class="small text-secondary">Export CSV:</span>
    @foreach (['daily' => 'Daily totals', 'queries' => 'Queries', 'pages' => 'Pages'] as $type => $text)
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('analytics.export', ['type' => $type, 'website' => $website->id, 'range' => 'custom', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">{{ $text }}</a>
    @endforeach
</div>

<div class="row g-3 mb-3">
    @foreach ([
        'clicks' => ['Total clicks', $current['clicks'] === null ? '—' : number_format($current['clicks']), '%'],
        'impressions' => ['Total impressions', $current['impressions'] === null ? '—' : number_format($current['impressions']), '%'],
        'ctr' => ['Average CTR', $current['ctr'] === null ? '—' : number_format($current['ctr'] * 100, 2).'%', ' pts'],
        'position' => ['Average position', $current['position'] === null ? '—' : number_format($current['position'], 1), ''],
    ] as $key => [$label, $value, $unit])
        <div class="col-6 col-lg-3">
            <div class="card panel h-100">
                <div class="card-body">
                    <div class="text-secondary small">{{ $label }}</div>
                    <div class="kpi">{{ $value }}</div>
                    @if ($changes[$key] === null)
                        <div class="small text-secondary">No comparison data</div>
                    @else
                        @php
                            $rounded = round($changes[$key], 2);
                            // Position mein kam number behtar hai
                            $good = $key === 'position' ? $rounded < 0 : $rounded > 0;
                        @endphp
                        <div class="small {{ $rounded == 0 ? 'text-secondary' : ($good ? 'text-success' : 'text-danger') }}">
                            {{ $rounded > 0 ? '▲' : ($rounded < 0 ? '▼' : '') }}
                            {{ number_format(abs($rounded), 2) }}{{ $unit }}
                            @if ($key === 'position' && $rounded != 0) ({{ $good ? 'better' : 'worse' }}) @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card panel mb-3">
    <div class="card-body">
        <h2 class="h6 fw-semibold">Clicks and impressions</h2>
        <div class="chart-box"><canvas id="trend" role="img" aria-label="Daily clicks and impressions trend"></canvas></div>
    </div>
</div>

@include('analytics.insights')

@include('analytics.ai')

<div class="row g-3">
    <div class="col-xl-6">
        @include('analytics.table', ['title' => 'Top queries', 'heading' => 'Query', 'rows' => $queries])
    </div>
    <div class="col-xl-6">
        @include('analytics.table', ['title' => 'Top pages', 'heading' => 'Page', 'rows' => $pages])
    </div>
</div>

@unless ($website->isDemo())
    <p class="text-secondary small mt-3">Query totals may not match overall totals because Google omits some anonymized queries.</p>
@endunless
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const trend = @json($chart);

    // Custom date badalte hi range "Custom" ho jaye
    ['from', 'to'].forEach(id => document.getElementById(id).addEventListener('change', () => {
        document.getElementById('range').value = 'custom';
    }));

    new Chart(document.getElementById('trend'), {
        type: 'line',
        data: {
            labels: trend.labels,
            datasets: [
                { label: 'Clicks', data: trend.clicks, borderColor: '#2563eb', backgroundColor: '#2563eb', yAxisID: 'y', tension: 0.3, pointRadius: 2 },
                { label: 'Impressions', data: trend.impressions, borderColor: '#9333ea', backgroundColor: '#9333ea', borderDash: [6, 4], yAxisID: 'y1', tension: 0.3, pointRadius: 2 },
            ],
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: { grid: { display: false }, ticks: { maxTicksLimit: 10 } },
                y: { beginAtZero: true, title: { display: true, text: 'Clicks' } },
                y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Impressions' } },
            },
        },
    });
</script>
@endpush
