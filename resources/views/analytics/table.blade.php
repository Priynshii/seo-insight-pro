<div class="card panel h-100">
    <div class="card-body pb-0"><h2 class="h6 fw-semibold">{{ $title }}</h2></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead>
                <tr>
                    <th>{{ $heading }}</th>
                    <th class="text-end">Clicks</th>
                    <th class="text-end">Impr.</th>
                    <th class="text-end">CTR</th>
                    <th class="text-end">Position</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="text-break">{{ $row['label'] }}</td>
                        <td class="text-end">{{ number_format($row['clicks']) }}</td>
                        <td class="text-end">{{ number_format($row['impressions']) }}</td>
                        <td class="text-end">{{ $row['ctr'] === null ? '—' : number_format($row['ctr'] * 100, 2).'%' }}</td>
                        <td class="text-end">{{ $row['position'] === null ? '—' : number_format($row['position'], 1) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-4">No data for this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
