<div class="card panel mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
            <h2 class="h6 fw-semibold mb-0">SEO insights <span class="text-secondary fw-normal small">(rule-based)</span></h2>
            @if ($insights['simulated'])
                <span class="badge text-bg-warning">Based on SIMULATED DATA</span>
            @endif
        </div>

        <ul class="small mb-3">
            @foreach ($insights['summary'] as $line)
                <li>{{ $line }}</li>
            @endforeach
        </ul>

        @foreach ($insights['suggestions'] as $suggestion)
            <div class="border-start border-3 border-primary ps-3 mb-2">
                <div class="fw-semibold small">{{ $suggestion['title'] }}</div>
                <div class="small text-secondary text-break">{{ $suggestion['detail'] }}</div>
            </div>
        @endforeach
    </div>
</div>
