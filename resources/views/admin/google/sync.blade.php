<div class="card panel mt-3">
    <div class="card-body">
        <h2 class="h6 fw-semibold">Data sync</h2>

        @if ($connection?->connection_status === 'connected' && $website->status === 'active')
            <form method="POST" action="{{ route('admin.google.sync', $website) }}" class="row g-2 mb-3">
                @csrf
                <div class="col-auto">
                    <select name="days" class="form-select" aria-label="Period">
                        <option value="7">Last 7 days</option>
                        <option value="28">Last 28 days</option>
                        <option value="90">Last 90 days</option>
                        <option value="480">History (last 480 days)</option>
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-primary">Sync now</button></div>
            </form>
        @else
            <p class="text-secondary small">Sync is available after a successful connection test, for active websites.</p>
        @endif

        <div class="table-responsive">
            <table class="table table-sm small mb-0">
                <thead><tr><th>Started (UTC)</th><th>Status</th><th>Attempts</th><th>Result</th></tr></thead>
                <tbody>
                    @forelse ($website->syncLogs()->latest('id')->limit(10)->get() as $log)
                        <tr>
                            <td class="text-nowrap">{{ $log->started_at?->format('d M H:i') }}</td>
                            <td>{{ ucfirst($log->status) }}</td>
                            <td>{{ $log->attempts }}</td>
                            <td>
                                {{ $log->message }}
                                @if ($log->status === 'success' && $log->meta)
                                    <div class="text-secondary">
                                        {{ $log->meta['from'] }} to {{ $log->meta['to'] }}:
                                        {{ $log->meta['daily'] }} days, {{ $log->meta['queries'] }} query rows, {{ $log->meta['pages'] }} page rows
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary">No sync runs yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
