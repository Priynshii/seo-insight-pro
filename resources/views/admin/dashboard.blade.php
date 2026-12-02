@extends('layouts.app')

@section('title', 'Admin')

@section('content')


<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">Admin overview</h1>
        <div class="text-secondary small">Clients, websites and data sources at a glance</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.clients.create') }}" class="btn btn-outline-primary btn-sm">Add client</a>
        <a href="{{ route('admin.websites.create') }}" class="btn btn-primary btn-sm">Add website</a>
    </div>
</div>

<div class="row g-3 mb-3">
    @foreach ([
        ['Clients', $clientCount, 'Client accounts', 'primary'],
        ['Websites', $websiteCount, 'All managed websites', 'dark'],
        ['Demo websites', $demoCount, 'Use simulated data', 'warning'],
        ['Verified GSC connections', $verifiedCount, 'Passed connection test', 'success'],
    ] as [$label, $value, $note, $color])
        <div class="col-6 col-lg-3">
            <div class="card panel h-100 border-top border-4 border-{{ $color }}">
                <div class="card-body">
                    <div class="text-secondary small">{{ $label }}</div>
                    <div class="display-6 fw-bold">{{ $value }}</div>
                    <div class="text-secondary small">{{ $note }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

@include('admin.partials.pending-signups')

<form method="GET" action="{{ route('admin.dashboard') }}" class="card panel mb-3" role="search">
    <div class="card-body d-flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ $search }}" maxlength="100" class="form-control flex-grow-1 w-auto"
               placeholder="Search by website name, URL or client name" aria-label="Search websites">
        <button class="btn btn-primary">Search</button>
        @if ($search !== '')
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Clear</a>
        @endif
    </div>
</form>

<div class="card panel">
    <div class="card-body pb-0 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-semibold">{{ $search === '' ? 'Recently added websites' : 'Search results (up to 50)' }}</h2>
        <a href="{{ route('admin.websites.index') }}" class="small">View all</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Website</th><th>Client</th><th>Data source</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($recentWebsites as $website)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $website->name }}</div>
                            <div class="small text-secondary text-break">{{ $website->url }}</div>
                        </td>
                        <td>{{ $website->user->name }}</td>
                        <td>
                            @if ($website->isDemo())
                                <span class="badge text-bg-warning">SIMULATED DATA</span>
                            @else
                                <span class="badge text-bg-secondary">Google Search Console source</span>
                            @endif
                        </td>
                        <td>{{ ucfirst($website->status) }}</td>
                        <td class="text-end">
                            <a href="{{ route('analytics', ['website' => $website->id]) }}" class="btn btn-sm btn-outline-primary text-nowrap">View analytics</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-4">{{ $search === '' ? 'No websites yet.' : 'No matching websites found.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
