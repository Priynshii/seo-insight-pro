@extends('layouts.app')

@section('title', 'Websites')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Websites</h1>
    <a href="{{ route('admin.websites.create') }}" class="btn btn-primary">Add website</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Website</th><th>Client</th><th>Data source</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($websites as $website)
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
                        <td class="text-end text-nowrap">
                            @unless ($website->isDemo())
                                <a href="{{ route('admin.google.show', $website) }}" class="btn btn-sm btn-outline-primary">Google</a>
                            @endunless
                            <a href="{{ route('admin.websites.edit', $website) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-4">No websites yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $websites->links('pagination::bootstrap-5') }}</div>
@endsection
