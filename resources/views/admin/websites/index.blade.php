@extends('layouts.app')

@section('title', 'Websites')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">Websites</h1>
        <div class="text-secondary small">Every website, its owner and where its data comes from.</div>
    </div>
    <a href="{{ route('admin.websites.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1"><i data-lucide="plus"></i> Add website</a>
</div>

<div class="card panel">
    <div class="card-body pb-2">
        <input type="search" class="form-control" data-row-filter="websites-table" placeholder="Filter websites on this page by name, address or client..." aria-label="Filter websites">
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="websites-table">
            <thead><tr><th>Website</th><th>Client</th><th>Data source</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($websites as $website)
                    <tr data-search="{{ strtolower($website->name.' '.$website->url.' '.$website->user->name) }}">
                        <td>
                            <div class="fw-semibold">{{ $website->name }}</div>
                            <div class="small text-secondary text-break">{{ $website->url }}</div>
                        </td>
                        <td>{{ $website->user->name }}</td>
                        <td>
                            @if ($website->isDemo())
                                <span class="badge text-bg-warning demo-badge">SIMULATED DATA</span>
                            @else
                                <span class="badge text-bg-secondary demo-badge">Google Search Console source</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge rounded-pill {{ $website->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($website->status) }}</span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('analytics', ['website' => $website->id]) }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1"><i data-lucide="bar-chart-3"></i> Analytics</a>
                            @unless ($website->isDemo())
                                <a href="{{ route('admin.google.show', $website) }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1"><i data-lucide="plug"></i> Google</a>
                            @endunless
                            <a href="{{ route('admin.websites.edit', $website) }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1"><i data-lucide="pencil"></i> Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-5">No websites yet. Use "Add website" to create the first one.</td></tr>
                @endforelse
                <tr class="js-nomatch d-none"><td colspan="5" class="text-center text-secondary py-4">Nothing matches your filter.</td></tr>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $websites->links('pagination::bootstrap-5') }}</div>
@endsection
