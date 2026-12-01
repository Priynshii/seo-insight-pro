@extends('layouts.app')

@section('title', 'My websites')

@section('content')
<h1 class="h4 mb-4">My websites</h1>

@forelse ($websites as $website)
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <div class="fw-semibold">{{ $website->name }}</div>
                <div class="text-secondary small">{{ $website->url }}</div>
            </div>
            <a class="btn btn-sm btn-primary ms-auto" href="{{ route('analytics', ['website' => $website->id]) }}">View analytics</a>
            @if ($website->isDemo())
                <span class="badge text-bg-warning">SIMULATED DATA</span>
            @else
                <span class="badge text-bg-secondary">Google Search Console source</span>
            @endif
        </div>
    </div>
@empty
    <div class="alert alert-info">No websites have been assigned to your account yet.</div>
@endforelse
@endsection
