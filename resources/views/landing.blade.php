@extends('layouts.public')

@section('title', 'SEO analytics for agencies and clients')

@section('body')
<div class="hero">
    <div class="container py-3 d-flex justify-content-between align-items-center">
        <a href="{{ url('/') }}" class="text-white text-decoration-none fw-semibold d-flex align-items-center gap-2">
            <span class="brand-mark"><i data-lucide="line-chart"></i></span> SEO Insight Pro
        </a>
        <div class="d-flex align-items-center gap-2">
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-light" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Change theme"><i data-lucide="sun-moon"></i></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><button class="dropdown-item" data-theme="light">Light</button></li>
                    <li><button class="dropdown-item" data-theme="dark">Dark</button></li>
                    <li><button class="dropdown-item" data-theme="system">System</button></li>
                </ul>
            </div>
            @if (config('services.registration.enabled'))
                <a href="{{ route('register') }}" class="btn btn-sm btn-outline-light">Sign up</a>
            @endif
            <a href="{{ route('login') }}" class="btn btn-sm btn-primary">Log in</a>
        </div>
    </div>

    <div class="container py-5">
        <div class="row align-items-center g-5 py-lg-4">
            <div class="col-lg-6">
                <span class="badge rounded-pill text-bg-dark border border-secondary-subtle mb-3">Multi-client SEO analytics</span>
                <h1 class="display-5 fw-bold text-white mb-3">Turn search data into clear SEO actions</h1>
                <p class="lead mb-4">One workspace to track clicks, impressions, CTR and rankings for every client website, compare periods, export reports and get practical suggestions.</p>
                <div class="d-flex flex-wrap gap-2">
                    @if (config('services.registration.enabled'))
                        <a href="{{ route('register') }}" class="btn btn-primary btn-lg px-4">Create account</a>
                        <a href="{{ route('login') }}" class="btn btn-outline-light btn-lg px-4">Log in</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary btn-lg px-4">Log in</a>
                    @endif
                    <a href="#features" class="btn btn-link text-white btn-lg px-3">See features</a>
                </div>
                <p class="small text-secondary mt-3 mb-0">
                    @if (config('services.registration.enabled'))
                        Create a free account. An administrator approves new accounts, then you can explore the dashboard with a sample website.
                    @else
                        Accounts are created by an administrator.
                    @endif
                </p>
            </div>
            <div class="col-lg-6">
                <div class="preview" aria-hidden="true">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="small text-secondary">Illustrative layout, not real data</span>
                        <span class="badge text-bg-warning demo-badge">SIMULATED DATA</span>
                    </div>
                    <div class="row g-2 mb-3">
                        @foreach (['Clicks', 'Impressions', 'CTR', 'Position'] as $label)
                            <div class="col-3"><div class="rounded-3 p-2" style="background: rgba(148,163,184,.1)">
                                <div class="small text-secondary">{{ $label }}</div>
                                <div class="rounded-pill mt-1" style="height: 10px; width: 70%; background: rgba(148,163,184,.35)"></div>
                            </div></div>
                        @endforeach
                    </div>
                    <svg viewBox="0 0 400 130" class="w-100" role="img" aria-label="Illustration of a trend chart">
                        <polyline fill="none" stroke="#14b8a6" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" points="0,95 40,80 80,88 120,60 160,70 200,45 240,55 280,30 320,40 360,18 400,28"/>
                        <polyline fill="none" stroke="#818cf8" stroke-width="3" stroke-dasharray="6 5" stroke-linecap="round" points="0,110 40,100 80,104 120,85 160,92 200,72 240,80 280,60 320,68 360,50 400,56"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>
</div>

<section class="container py-5" id="features">
    <div class="text-center mb-5">
        <h2 class="h2 fw-bold">Everything in one dashboard</h2>
        <p class="text-secondary mb-0">Built for administrators who manage several client websites.</p>
    </div>
    <div class="row g-4">
        @foreach ([
            ['users', 'Admin and client access', 'Administrators manage clients and websites. Each client sees only their own websites.'],
            ['bar-chart-3', 'Interactive dashboard', 'Clicks, impressions, CTR and average position with trend charts and previous-period comparison.'],
            ['search', 'Top queries and pages', 'Filter and sort the queries and pages that bring visitors from search.'],
            ['plug', 'Google Search Console ready', 'Designed to import data with read-only Google access, daily sync and sync logs.'],
            ['lightbulb', 'Smart SEO suggestions', 'Rule-based findings, plus optional AI-written suggestions from a local model.'],
            ['download', 'CSV reports', 'Export daily totals, queries and pages, with the data source written in every row.'],
        ] as [$icon, $title, $text])
            <div class="col-md-6 col-lg-4">
                <div class="card panel h-100"><div class="card-body">
                    <span class="feature-icon mb-3"><i data-lucide="{{ $icon }}"></i></span>
                    <h3 class="h6 fw-semibold">{{ $title }}</h3>
                    <p class="text-secondary small mb-0">{{ $text }}</p>
                </div></div>
            </div>
        @endforeach
    </div>
</section>

<section class="container pb-5">
    <div class="card panel"><div class="card-body p-4 p-lg-5">
        <h2 class="h4 fw-bold mb-4">How it works</h2>
        <div class="row g-4">
            @foreach ([
                ['Add a client and website', 'The administrator creates the client account and adds the website.'],
                ['Connect the data source', 'Real websites use Google Search Console. Demo websites use simulated data.'],
                ['Read, compare and act', 'Open the dashboard, compare periods, export CSV files and review suggestions.'],
            ] as $n => [$title, $text])
                <div class="col-md-4 d-flex gap-3">
                    <span class="step-no">{{ $n + 1 }}</span>
                    <div><div class="fw-semibold">{{ $title }}</div><div class="text-secondary small">{{ $text }}</div></div>
                </div>
            @endforeach
        </div>
    </div></div>
</section>

<footer class="container pb-4 text-center small text-secondary">
    Demo websites are always labelled <strong>SIMULATED DATA</strong>. SEO Insight Pro
</footer>
@endsection
