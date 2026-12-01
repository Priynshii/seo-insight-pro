@if ($current['days'] > 0)
<div class="card panel mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="h6 fw-semibold mb-0">AI suggestions <span class="text-secondary fw-normal small">(local AI model)</span></h2>
            <form method="POST" action="{{ route('analytics.ai') }}"
                  onsubmit="const b = this.querySelector('button'); b.disabled = true; b.textContent = 'Generating, please wait...';">
                @csrf
                <input type="hidden" name="website" value="{{ $website->id }}">
                <input type="hidden" name="range" value="custom">
                <input type="hidden" name="from" value="{{ $from->toDateString() }}">
                <input type="hidden" name="to" value="{{ $to->toDateString() }}">
                <button class="btn btn-sm btn-primary">Generate AI suggestions</button>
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
                <ul class="small mt-2">
                    @foreach (session('ai')['suggestions'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
                <p class="text-secondary small mb-0">
                    Model: {{ session('ai')['model'] }}. The AI writes suggestions only. Performance figures and changes
                    are calculated by the app and shown in the rule-based section. AI suggestions can be wrong, so review them before acting.
                </p>
            </div>
        @endif
    </div>
</div>
@endif
