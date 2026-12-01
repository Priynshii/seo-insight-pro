<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') | SEO Insight Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .panel { border: 0; border-radius: .75rem; box-shadow: 0 1px 3px rgba(15, 23, 42, .1); }
        .kpi { font-size: 1.75rem; font-weight: 700; }
        .chart-box { position: relative; height: 320px; }
    </style>
</head>
<body class="bg-light">
    @auth
        <nav class="navbar navbar-dark bg-dark">
            <div class="container">
                <a class="navbar-brand fw-semibold" href="{{ route('dashboard') }}">SEO Insight Pro</a>
                <div class="d-flex align-items-center gap-3">
                    <a class="link-light text-decoration-none" href="{{ route('analytics') }}">Analytics</a>
                    <span class="text-white-50 small d-none d-sm-inline">
                        {{ auth()->user()->name }} ({{ ucfirst(auth()->user()->role) }})
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-outline-light btn-sm">Log out</button>
                    </form>
                </div>
            </div>
        </nav>
    @endauth

    <main class="container py-4">
        @auth
            @if (auth()->user()->isAdmin())
                @include('partials.admin-nav')
            @endif
        @endauth

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
