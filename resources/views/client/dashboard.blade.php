@extends('layouts.app')

@section('title', 'My websites')

@section('content')
<div class="mb-4">
    <h1 class="h4 mb-1">My websites</h1>
    <div class="text-secondary small">Choose a website to open its analytics.</div>
    <div class="text-secondary small">Websites marked SIMULATED DATA use demo numbers. Real websites are connected to Google Search Console by an administrator.</div>
</div>

<div class="row g-3">
    @forelse ($websites as $website)
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card panel h-100">
                <div class="card-body d-flex flex-column gap-2">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="min-w-0">
                            <div class="fw-semibold">{{ $website->name }}</div>
                            <div class="text-secondary small text-break">{{ $website->url }}</div>
                        </div>
                        @if ($website->isDemo())
                            <span class="badge text-bg-warning demo-badge" title="Simulated data for demonstration. Not real website traffic.">SIMULATED DATA</span>
                        @else
                            <span class="badge text-bg-secondary demo-badge">Google Search Console source</span>
                        @endif
                    </div>
                    @unless ($website->isDemo())
                        @include('client.partials-connection', ['website' => $website])
                    @endunless
                    <a class="btn btn-sm btn-primary mt-auto align-self-start d-inline-flex align-items-center gap-1" href="{{ route('analytics', ['website' => $website->id]) }}">
                        <i data-lucide="bar-chart-3"></i> View analytics
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card panel text-center p-5 text-secondary">
                <div class="mb-2"><i data-lucide="globe" style="width: 2rem; height: 2rem;"></i></div>
                No websites have been assigned to your account yet.
            </div>
        </div>
    @endforelse
</div>
@endsection
