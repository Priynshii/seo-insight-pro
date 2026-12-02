@php
    $connection = $website->googleConnection;
    $lastDate = $website->daily_metrics_max_metric_date;
    $lastSync = $website->syncLogs()->latest('id')->first();
    $state = $connection?->connection_status;
@endphp
<div class="border rounded-3 p-2 small">
    <div class="d-flex align-items-center gap-2 fw-semibold">
        @if ($state === 'connected')
            <i data-lucide="check-circle-2" class="text-success"></i> Connected to Google Search Console
        @elseif ($state === 'failed')
            <i data-lucide="alert-triangle" class="text-danger"></i> Connection problem
        @elseif ($state === 'pending')
            <i data-lucide="clock" class="text-warning"></i> Connection not verified yet
        @else
            <i data-lucide="plug-zap" class="text-secondary"></i> Not connected yet
        @endif
    </div>
    <ul class="list-unstyled text-secondary mb-0 mt-1">
        @if ($state === 'connected' && $connection->last_verified_at)
            <li>Connection verified {{ \Illuminate\Support\Carbon::parse($connection->last_verified_at)->diffForHumans() }}</li>
        @elseif (! $connection)
            <li>An administrator needs to link this website to Search Console.</li>
        @endif
        <li>
            @if ($lastDate)
                Latest data: {{ \Illuminate\Support\Carbon::parse($lastDate)->format('d M Y') }}
            @else
                No performance data yet. Search Console can take a few days to report on a new site.
            @endif
        </li>
        @if ($lastSync)
            <li>Last sync: {{ ucfirst($lastSync->status) }}@if ($lastSync->finished_at), {{ \Illuminate\Support\Carbon::parse($lastSync->finished_at)->diffForHumans() }}@endif</li>
        @endif
    </ul>
</div>
