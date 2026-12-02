<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') | SEO Insight Pro</title>
    @include('partials.head')
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar d-none d-lg-flex">
            <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark"><i data-lucide="line-chart"></i></span> SEO Insight Pro</a>
            @include('partials.navitems')
            <div class="side-foot">
                <div class="fw-semibold text-white">{{ auth()->user()->name }}</div>
                <div>{{ ucfirst(auth()->user()->role) }} account</div>
            </div>
        </aside>

        <div class="offcanvas offcanvas-start sidebar-offcanvas d-lg-none" tabindex="-1" id="sidebarMobile" aria-label="Menu">
            <div class="offcanvas-header">
                <a class="brand text-white text-decoration-none fw-semibold d-flex align-items-center gap-2" href="{{ route('dashboard') }}"><span class="brand-mark"><i data-lucide="line-chart"></i></span> SEO Insight Pro</a>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body pt-0">
                @include('partials.navitems')
            </div>
        </div>

        <div class="app-main">
            <header class="topbar">
                <div class="d-flex align-items-center gap-2 px-3 px-lg-4 py-2">
                    <button class="btn btn-sm btn-outline-secondary d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sidebarMobile" aria-label="Open menu"><i data-lucide="menu"></i></button>
                    <div class="fw-semibold d-none d-md-block">@yield('title', 'Dashboard')</div>
                    <div class="ms-auto d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#cmd" aria-label="Open quick search" title="Quick search (Ctrl + K)">
                            <i data-lucide="search"></i><span class="d-none d-md-inline small text-secondary">Search... Ctrl K</span>
                        </button>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Change theme"><i data-lucide="sun-moon"></i></button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><button class="dropdown-item" data-theme="light"><i data-lucide="sun"></i> Light</button></li>
                                <li><button class="dropdown-item" data-theme="dark"><i data-lucide="moon"></i> Dark</button></li>
                                <li><button class="dropdown-item" data-theme="system"><i data-lucide="monitor"></i> System</button></li>
                            </ul>
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                                <i data-lucide="user-round"></i><span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><span class="dropdown-item-text small text-secondary">{{ ucfirst(auth()->user()->role) }} account</span></li>
                                <li><a class="dropdown-item" href="{{ route('account') }}"><i data-lucide="settings"></i> Account settings</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}" id="logout-form">
                                        @csrf
                                        <button class="dropdown-item"><i data-lucide="log-out"></i> Log out</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </header>

            <main class="px-3 px-lg-4 py-4 fade-up" style="max-width: 1400px">
                @yield('content')
            </main>
        </div>
    </div>

    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1100">
        @if (session('success'))
            <div class="toast align-items-center text-bg-success border-0 js-toast" role="status" aria-live="polite" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">{{ session('success') }}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        @endif
        <div class="toast align-items-center text-bg-dark border-0" id="copy-toast" role="status" aria-live="polite" aria-atomic="true">
            <div class="d-flex"><div class="toast-body">Copied to clipboard</div></div>
        </div>
    </div>

    <div class="modal fade" id="cmd" tabindex="-1" aria-label="Quick search">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="p-3 border-bottom">
                    <input id="cmd-input" type="text" class="form-control" placeholder="Type to search pages and actions..." autocomplete="off">
                </div>
                <div class="p-2" id="cmd-list" style="max-height: 50vh; overflow-y: auto;">
                    @php
                        $commands = [['Analytics dashboard', route('analytics'), 'bar-chart-3'], ['Account settings', route('account'), 'settings']];
                        if (auth()->user()->isAdmin()) {
                            $commands = array_merge($commands, [
                                ['Admin overview', route('admin.dashboard'), 'layout-dashboard'],
                                ['Clients', route('admin.clients.index'), 'users'],
                                ['Websites', route('admin.websites.index'), 'globe'],
                                ['Add website', route('admin.websites.create'), 'plus'],
                                ['Add client', route('admin.clients.create'), 'user-plus'],
                            ]);
                        }
                    @endphp
                    @foreach ($commands as [$label, $url, $icon])
                        <a href="{{ $url }}" class="cmd-item d-flex align-items-center gap-2 p-2 text-body text-decoration-none" data-label="{{ strtolower($label) }}">
                            <i data-lucide="{{ $icon }}"></i> {{ $label }}
                        </a>
                    @endforeach
                    <button type="button" class="cmd-item d-flex align-items-center gap-2 p-2 w-100 border-0 bg-transparent text-body text-start" data-theme="dark" data-label="dark theme"><i data-lucide="moon"></i> Switch to dark theme</button>
                    <button type="button" class="cmd-item d-flex align-items-center gap-2 p-2 w-100 border-0 bg-transparent text-body text-start" data-theme="light" data-label="light theme"><i data-lucide="sun"></i> Switch to light theme</button>
                    <button type="button" class="cmd-item d-flex align-items-center gap-2 p-2 w-100 border-0 bg-transparent text-body text-start" id="cmd-logout" data-label="log out"><i data-lucide="log-out"></i> Log out</button>
                    <div class="text-center text-secondary small p-3 d-none" id="cmd-empty">Nothing found.</div>
                </div>
            </div>
        </div>
    </div>

    @include('partials.foot')
    @stack('scripts')
</body>
</html>
