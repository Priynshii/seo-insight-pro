<div class="card panel h-100">
    <div class="card-body pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h2 class="h6 fw-semibold mb-0">{{ $title }} <span class="text-secondary fw-normal small">({{ count($rows) }})</span></h2>
        <input type="search" class="form-control form-control-sm w-auto" style="min-width: 12rem" data-table-filter="{{ $id }}"
               placeholder="Filter {{ strtolower($heading) }}s..." aria-label="Filter {{ strtolower($heading) }}s">
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0" id="{{ $id }}">
            <thead>
                <tr>
                    <th data-sort="text">{{ $heading }} <span class="sort-mark">⇅</span></th>
                    <th class="text-end" data-sort="number">Clicks <span class="sort-mark">⇅</span></th>
                    <th class="text-end" data-sort="number">Impr. <span class="sort-mark">⇅</span></th>
                    <th class="text-end" data-sort="number">CTR <span class="sort-mark">⇅</span></th>
                    <th class="text-end" data-sort="number">Position <span class="sort-mark">⇅</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="text-break" data-value="{{ strtolower($row['label']) }}">{{ $row['label'] }}</td>
                        <td class="text-end" data-value="{{ $row['clicks'] }}">{{ number_format($row['clicks']) }}</td>
                        <td class="text-end" data-value="{{ $row['impressions'] }}">{{ number_format($row['impressions']) }}</td>
                        <td class="text-end" data-value="{{ $row['ctr'] ?? -1 }}">{{ $row['ctr'] === null ? '—' : number_format($row['ctr'] * 100, 2).'%' }}</td>
                        <td class="text-end" data-value="{{ $row['position'] ?? -1 }}">{{ $row['position'] === null ? '—' : number_format($row['position'], 1) }}</td>
                    </tr>
                @empty
                    <tr class="js-empty"><td colspan="5" class="text-center text-secondary py-4">No data for this period.</td></tr>
                @endforelse
                <tr class="js-nomatch d-none"><td colspan="5" class="text-center text-secondary py-4">Nothing matches your filter.</td></tr>
            </tbody>
        </table>
    </div>
</div>
