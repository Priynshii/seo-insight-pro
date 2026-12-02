@extends('layouts.app')

@section('title', 'Clients')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">Clients</h1>
        <div class="text-secondary small">Client accounts and how many websites each one has.</div>
    </div>
    <a href="{{ route('admin.clients.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1"><i data-lucide="user-plus"></i> Add client</a>
</div>

<div class="card panel">
    <div class="card-body pb-2">
        <input type="search" class="form-control" data-row-filter="clients-table" placeholder="Filter clients on this page by name or email..." aria-label="Filter clients">
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="clients-table">
            <thead><tr><th>Name</th><th>Email</th><th>Status</th><th class="text-center">Websites</th><th></th></tr></thead>
            <tbody>
                @forelse ($clients as $client)
                    <tr data-search="{{ strtolower($client->name.' '.$client->email) }}">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar">{{ strtoupper(mb_substr($client->name, 0, 1)) }}</span>
                                <span class="fw-semibold">{{ $client->name }}</span>
                            </div>
                        </td>
                        <td class="text-break">{{ $client->email }}</td>
                        <td>
                            @if ($client->status === 'pending')
                                <span class="badge text-bg-warning">Pending approval</span>
                            @elseif ($client->status === 'rejected')
                                <span class="badge text-bg-danger">Rejected</span>
                            @else
                                <span class="badge text-bg-success">Active</span>
                            @endif
                        </td>
                        <td class="text-center"><span class="badge rounded-pill text-bg-secondary">{{ $client->websites_count }}</span></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                                @if ($client->status === 'pending')
                                    @include('admin.partials.approval-buttons', ['person' => $client])
                                @endif
                                <a href="{{ route('admin.clients.edit', $client) }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1"><i data-lucide="pencil"></i> Edit</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-5">No clients yet. Use "Add client" to create the first one.</td></tr>
                @endforelse
                <tr class="js-nomatch d-none"><td colspan="5" class="text-center text-secondary py-4">Nothing matches your filter.</td></tr>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $clients->links('pagination::bootstrap-5') }}</div>
@endsection
