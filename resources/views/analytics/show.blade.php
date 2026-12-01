@extends('layouts.app')

@section('title', 'Analytics')

@section('content')
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="h4 mb-0">{{ $website->name }}</h1>
            @if ($website->isDemo())
                <span class="badge text-bg-warning demo-badge" title="Simulated data for demonstration. Not real website traffic.">SIMULATED DATA</span>
            @else
                <span class="badge text-bg-primary demo-badge">Google Search Console source</span>
            @endif
        </div>
        <div class="text-secondary small text-break d-flex align-items-center gap-1">
            {{ $website->url }}
            <button type="button" class="btn btn-sm btn-link p-0 text-secondary" data-copy="{{ $website->url }}" title="Copy website address" aria-label="Copy website address"><i data-lucide="copy"></i></button>
        </div>
    </div>
    <div class="dropdown">
        <button class="btn btn-sm btn-outline-secondary dropdown-toggle d-inline-flex align-items-center gap-1" data-bs-toggle="dropdown" aria-expanded="false">
            <i data-lucide="download"></i> Export CSV
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            @foreach (['daily' => 'Daily totals', 'queries' => 'Queries', 'pages' => 'Pages'] as $type => $text)
                <li><a class="dropdown-item" href="{{ route('analytics.export', ['type' => $type, 'website' => $website->id, 'range' => 'custom', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">{{ $text }}</a></li>
            @endforeach
        </ul>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<form method="GET" action="{{ route('analytics') }}" class="card panel mb-3" id="filters">
    <div class="card-body row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label for="website" class="form-label small mb-1">Website</label>
            <select id="website" name="website" class="form-select">
                @foreach ($websites as $option)
                    <option value="{{ $option->id }}" @selected($option->is($website))>{{ $option->name }}{{ $option->isDemo() ? ' (demo)' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-auto">
            <span class="form-label small mb-1 d-block">Date range</span>
            <div class="btn-group w-100" role="group" aria-label="Date range">
                @foreach (['7' => '7 days', '28' => '28 days', '90' => '90 days', 'custom' => 'Custom'] as $value => $label)
                    <input type="radio" class="btn-check" name="range" id="range-{{ $value }}" value="{{ $value }}" @checked((string) $value === $range)>
                    <label class="btn btn-outline-primary btn-sm" for="range-{{ $value }}">{{ $label }}</label>
                @endforeach
            </div>
        </div>
        <div class="col-6 col-md-2">
            <label for="from" class="form-label small mb-1">From</label>
            <input id="from" type="date" name="from" value="{{ $from->toDateString() }}" class="form-control form-control-sm">
        </div>
        <div class="col-6 col-md-2">
            <label for="to" class="form-label small mb-1">To</label>
            <input id="to" type="date" name="to" value="{{ $to->toDateString() }}" class="form-control form-control-sm">
        </div>
        <div class="col-12 col-md-auto ms-md-auto">
            <button class="btn btn-primary btn-sm w-100" id="apply">Apply</button>
        </div>
    </div>
</form>

<p class="text-secondary small">
    {{ $from->format('d M Y') }} to {{ $to->format('d M Y') }}, compared with
    {{ $previousFrom->format('d M Y') }} to {{ $previousTo->format('d M Y') }}.
    Days with data: {{ $current['days'] }} of {{ $length }} (previous: {{ $previous['days'] }} of {{ $length }}).
</p>

@if ($current['days'] === 0)
    <div class="alert alert-info d-flex align-items-center gap-2">
        <i data-lucide="info"></i>
        <div>
            @if ($website->isDemo())
                No simulated data exists for this period.
            @else
                No data. Nothing from Google Search Console has been imported for this period.
            @endif
        </div>
    </div>
@endif

<div class="row g-3 mb-3">
    @foreach ([
        'clicks' => ['Total clicks', $current['clicks'] === null ? '—' : number_format($current['clicks']), '%', 'mouse-pointer-click'],
        'impressions' => ['Total impressions', $current['impressions'] === null ? '—' : number_format($current['impressions']), '%', 'eye'],
        'ctr' => ['Average CTR', $current['ctr'] === null ? '—' : number_format($current['ctr'] * 100, 2).'%', ' pts', 'percent'],
        'position' => ['Average position', $current['position'] === null ? '—' : number_format($current['position'], 1), '', 'list-ordered'],
    ] as $key => [$label, $value, $unit, $icon])
        <div class="col-6 col-lg-3">
            <div class="card panel h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <div class="text-secondary small">{{ $label }}</div>
                        <span class="kpi-icon"><i data-lucide="{{ $icon }}"></i></span>
                    </div>
                    <div class="kpi">{{ $value }}</div>
                    @if (in_array($key, ['clicks', 'impressions'], true) && $current['days'] > 0)
                        <div class="spark-box"><canvas data-spark="{{ $key }}" aria-hidden="true"></canvas></div>
                    @endif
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
                            <span class="text-secondary">vs previous</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card panel mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <div class="d-flex align-items-center gap-2">
                <h2 class="h6 fw-semibold mb-0">Clicks and impressions</h2>
                <button type="button" class="btn btn-sm btn-link text-secondary p-0" id="chart-png" title="Download chart as image" aria-label="Download chart as image"><i data-lucide="image-down"></i></button>
            </div>
            <div class="btn-group btn-group-sm" role="group" aria-label="Chart series">
                <input type="radio" class="btn-check" name="series" id="series-both" value="both" checked>
                <label class="btn btn-outline-secondary" for="series-both">Both</label>
                <input type="radio" class="btn-check" name="series" id="series-clicks" value="clicks">
                <label class="btn btn-outline-secondary" for="series-clicks">Clicks</label>
                <input type="radio" class="btn-check" name="series" id="series-impressions" value="impressions">
                <label class="btn btn-outline-secondary" for="series-impressions">Impressions</label>
            </div>
        </div>
        <div class="chart-box"><canvas id="trend" role="img" aria-label="Daily clicks and impressions trend"></canvas></div>
    </div>
</div>

@include('analytics.insights')

@include('analytics.ai')

<ul class="nav nav-pills mb-3" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-queries" type="button" role="tab">Top queries</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-pages" type="button" role="tab">Top pages</button></li>
</ul>
<div class="tab-content">
    <div class="tab-pane fade show active" id="tab-queries" role="tabpanel">
        @include('analytics.table', ['id' => 'queries-table', 'title' => 'Top queries', 'heading' => 'Query', 'rows' => $queries])
    </div>
    <div class="tab-pane fade" id="tab-pages" role="tabpanel">
        @include('analytics.table', ['id' => 'pages-table', 'title' => 'Top pages', 'heading' => 'Page', 'rows' => $pages])
    </div>
</div>

@unless ($website->isDemo())
    <p class="text-secondary small mt-3">Query totals may not match overall totals because Google omits some anonymized queries.</p>
@endunless
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    var trend = @json($chart);
    var filters = document.getElementById('filters');
    var customRange = document.getElementById('range-custom');

    // Website ya 7/28/90 din chunte hi dashboard badal jaye
    document.getElementById('website').addEventListener('change', function () { filters.submit(); });
    filters.querySelectorAll('input[name="range"]').forEach(function (radio) {
        radio.addEventListener('change', function () { if (radio.value !== 'custom') { filters.submit(); } });
    });
    ['from', 'to'].forEach(function (id) {
        document.getElementById(id).addEventListener('change', function () { customRange.checked = true; });
    });
    filters.addEventListener('submit', function () {
        var b = document.getElementById('apply');
        b.disabled = true;
        b.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';
    });

    // Chart
    function colors() {
        var style = getComputedStyle(document.documentElement);
        var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        return { text: dark ? '#adb5bd' : '#6c757d', grid: dark ? 'rgba(255,255,255,.08)' : 'rgba(0,0,0,.06)' };
    }
    var c = colors();
    Chart.defaults.color = c.text;

    var chart = new Chart(document.getElementById('trend'), {
        type: 'line',
        data: {
            labels: trend.labels,
            datasets: [
                { label: 'Clicks', data: trend.clicks, borderColor: '#0d9488', backgroundColor: '#0d9488', yAxisID: 'y', tension: 0.3, pointRadius: 2 },
                { label: 'Impressions', data: trend.impressions, borderColor: '#6366f1', backgroundColor: '#6366f1', borderDash: [6, 4], yAxisID: 'y1', tension: 0.3, pointRadius: 2 },
            ],
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: { grid: { display: false }, ticks: { maxTicksLimit: 10 } },
                y: { beginAtZero: true, grid: { color: c.grid }, title: { display: true, text: 'Clicks' } },
                y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Impressions' } },
            },
        },
    });

    document.addEventListener('themechange', function () {
        var n = colors();
        Chart.defaults.color = n.text;
        chart.options.scales.y.grid.color = n.grid;
        chart.options.scales.x.ticks.color = n.text;
        chart.options.scales.y.ticks.color = n.text;
        chart.options.scales.y1.ticks.color = n.text;
        chart.options.scales.y.title.color = n.text;
        chart.options.scales.y1.title.color = n.text;
        chart.update();
    });

    document.querySelectorAll('input[name="series"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            chart.setDatasetVisibility(0, radio.value !== 'impressions');
            chart.setDatasetVisibility(1, radio.value !== 'clicks');
            chart.update();
        });
    });

    // Chhote trend graphs (KPI cards mein)
    document.querySelectorAll('canvas[data-spark]').forEach(function (cv) {
        var key = cv.dataset.spark;
        new Chart(cv, {
            type: 'line',
            data: { labels: trend.labels, datasets: [{ data: trend[key], borderColor: key === 'clicks' ? '#0d9488' : '#6366f1', borderWidth: 2, pointRadius: 0, tension: 0.35 }] },
            options: { maintainAspectRatio: false, animation: false, events: [], plugins: { legend: { display: false }, tooltip: { enabled: false } }, scales: { x: { display: false }, y: { display: false, beginAtZero: true } } },
        });
    });

    document.getElementById('chart-png').addEventListener('click', function () {
        var a = document.createElement('a');
        a.href = chart.toBase64Image();
        a.download = 'trend-chart.png';
        a.click();
    });

    // Tables: live filter aur sort
    document.querySelectorAll('[data-table-filter]').forEach(function (input) {
        var table = document.getElementById(input.dataset.tableFilter);
        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var shown = 0;
            table.querySelectorAll('tbody tr:not(.js-nomatch):not(.js-empty)').forEach(function (row) {
                var match = q === '' || row.cells[0].textContent.toLowerCase().indexOf(q) !== -1;
                row.classList.toggle('d-none', !match);
                if (match) { shown++; }
            });
            var none = table.querySelector('.js-nomatch');
            if (none) { none.classList.toggle('d-none', shown > 0 || table.querySelector('.js-empty') !== null); }
        });
    });

    document.querySelectorAll('th[data-sort]').forEach(function (th) {
        th.addEventListener('click', function () {
            var table = th.closest('table');
            var body = table.tBodies[0];
            var index = th.cellIndex;
            var number = th.dataset.sort === 'number';
            var direction = th.dataset.dir === 'asc' ? 'desc' : 'asc';

            table.querySelectorAll('th').forEach(function (other) { other.classList.remove('sorted'); delete other.dataset.dir; });
            th.classList.add('sorted');
            th.dataset.dir = direction;

            var rows = Array.prototype.slice.call(body.querySelectorAll('tr:not(.js-nomatch):not(.js-empty)'));
            rows.sort(function (a, b) {
                var x = a.cells[index].dataset.value, y = b.cells[index].dataset.value;
                var result = number ? parseFloat(x) - parseFloat(y) : x.localeCompare(y);
                return direction === 'asc' ? result : -result;
            });
            rows.forEach(function (row) { body.insertBefore(row, body.querySelector('.js-nomatch')); });
        });
    });
</script>
@endpush
