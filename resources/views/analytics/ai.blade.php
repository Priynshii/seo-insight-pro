@if ($current['days'] > 0)
<div class="card panel mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="h6 fw-semibold mb-0">AI insights <span class="text-secondary fw-normal small">(local AI model)</span></h2>
            <form method="POST" action="{{ route('analytics.ai') }}"
                  onsubmit="const b = this.querySelector('button'); b.disabled = true; b.textContent = 'Generating, please wait...';">
                @csrf
                <input type="hidden" name="website" value="{{ $website->id }}">
                <input type="hidden" name="range" value="custom">
                <input type="hidden" name="from" value="{{ $from->toDateString() }}">
                <input type="hidden" name="to" value="{{ $to->toDateString() }}">
                <button class="btn btn-sm btn-primary">Generate AI insights</button>
            </form>
        </div>

        @if (session('ai_error'))
            <div class="alert alert-warning small mt-3 mb-0">{{ session('ai_error') }}</div>
        @endif

        @if (session('ai'))
            <div class="mt-3">
                <span class="badge text-bg-info">AI-generated</span>
                @if ($website->isDemo())
                    <span class="badge text-bg-warning">Based on SIMULATED DATA</span>
                @endif
                <p class="small mt-2 mb-2">{{ session('ai')['summary'] }}</p>
                <ul class="small">
                    @foreach (session('ai')['suggestions'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
                <p class="text-secondary small mb-0">
                    Model: {{ session('ai')['model'] }}. AI can misread or mix up data even when its numbers appear in your report.
                    Check it against the figures on this page before acting.
                </p>
            </div>
        @endif
    </div>
</div>
@endif
