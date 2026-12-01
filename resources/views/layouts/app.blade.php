<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') | SEO Insight Pro</title>
    <script>
        // Page dikhne se pehle theme lagao, taaki screen flash na ho
        (function () {
            var theme = 'system';
            try { theme = localStorage.getItem('theme') || 'system'; } catch (e) {}
            var dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --brand: #4f46e5; --brand-soft: rgba(79, 70, 229, .12); }
        body { background: var(--bs-tertiary-bg); }
        .btn-primary { --bs-btn-bg: var(--brand); --bs-btn-border-color: var(--brand); --bs-btn-hover-bg: #4338ca; --bs-btn-hover-border-color: #4338ca; --bs-btn-active-bg: #3730a3; --bs-btn-active-border-color: #3730a3; --bs-btn-disabled-bg: var(--brand); --bs-btn-disabled-border-color: var(--brand); }
        .btn { transition: transform .08s ease, box-shadow .15s ease, background-color .15s ease; }
        .btn:active:not(:disabled) { transform: scale(.97); }
        .panel { border: 1px solid var(--bs-border-color-translucent); border-radius: .75rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .06); background: var(--bs-body-bg); }
        .kpi { font-size: 1.6rem; font-weight: 700; letter-spacing: -.02em; }
        .kpi-icon { width: 2.25rem; height: 2.25rem; border-radius: .6rem; display: inline-flex; align-items: center; justify-content: center; background: var(--brand-soft); color: var(--brand); }
        .chart-box { position: relative; height: 320px; }
        .app-nav { background: var(--bs-body-bg); border-bottom: 1px solid var(--bs-border-color-translucent); }
        .brand-mark { width: 2rem; height: 2rem; border-radius: .55rem; background: var(--brand); color: #fff; display: inline-flex; align-items: center; justify-content: center; }
        .nav-pills { --bs-nav-pills-link-active-bg: var(--brand); }
        .fade-up { animation: fadeUp .35s ease both; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
        @media (prefers-reduced-motion: reduce) { .fade-up { animation: none; } .btn { transition: none; } }
        th[data-sort] { cursor: pointer; user-select: none; white-space: nowrap; }
        th[data-sort]:hover { color: var(--brand); }
        th[data-sort] .sort-mark { opacity: .35; font-size: .75em; }
        th[data-sort].sorted .sort-mark { opacity: 1; color: var(--brand); }
        .cmd-item { cursor: pointer; border-radius: .5rem; }
        .cmd-item.active, .cmd-item:hover { background: var(--brand-soft); }
        .demo-badge { font-size: .7rem; letter-spacing: .03em; }
        [data-lucide] { width: 1.1em; height: 1.1em; vertical-align: -.15em; }
    </style>
</head>
<body>
    @auth
        <nav class="navbar app-nav sticky-top">
            <div class="container">
                <a class="navbar-brand d-flex align-items-center gap-2 fw-semibold" href="{{ route('dashboard') }}">
                    <span class="brand-mark"><i data-lucide="line-chart"></i></span> SEO Insight Pro
                </a>
                <div class="d-flex align-items-center gap-2">
                    <a class="btn btn-sm btn-outline-secondary d-none d-sm-inline-flex align-items-center gap-1" href="{{ route('analytics') }}">
                        <i data-lucide="bar-chart-3"></i> Analytics
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#cmd"
                            title="Quick search (Ctrl + K)" aria-label="Open quick search">
                        <i data-lucide="search"></i><span class="d-none d-md-inline small text-secondary">Ctrl K</span>
                    </button>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Change theme" title="Theme">
                            <i data-lucide="sun-moon"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><button class="dropdown-item" data-theme="light"><i data-lucide="sun"></i> Light</button></li>
                            <li><button class="dropdown-item" data-theme="dark"><i data-lucide="moon"></i> Dark</button></li>
                            <li><button class="dropdown-item" data-theme="system"><i data-lucide="monitor"></i> System</button></li>
                        </ul>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" data-bs-toggle="dropdown" aria-expanded="false">
                            <i data-lucide="user-round"></i><span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><span class="dropdown-item-text small text-secondary">{{ ucfirst(auth()->user()->role) }} account</span></li>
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
        </nav>
    @endauth

    <main class="container py-4 fade-up">
        @auth
            @if (auth()->user()->isAdmin())
                @include('partials.admin-nav')
            @endif
        @endauth

        @yield('content')
    </main>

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

    @auth
        <div class="modal fade" id="cmd" tabindex="-1" aria-label="Quick search">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="p-3 border-bottom">
                        <input id="cmd-input" type="text" class="form-control" placeholder="Type to search pages and actions..." autocomplete="off">
                    </div>
                    <div class="p-2" id="cmd-list" style="max-height: 50vh; overflow-y: auto;">
                        @php
                            $commands = [['Analytics dashboard', route('analytics'), 'bar-chart-3']];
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
    @endauth

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
    <script>
        (function () {
            if (window.lucide) { lucide.createIcons(); }

            // Theme: Light / Dark / System
            function applyTheme(theme) {
                try { localStorage.setItem('theme', theme); } catch (e) {}
                var dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
                document.dispatchEvent(new CustomEvent('themechange'));
            }
            document.querySelectorAll('[data-theme]').forEach(function (el) {
                el.addEventListener('click', function () { applyTheme(el.dataset.theme); });
            });

            // Tooltips
            document.querySelectorAll('[data-bs-toggle="tooltip"], [title]:not(.modal *)').forEach(function (el) {
                if (el.getAttribute('title')) { new bootstrap.Tooltip(el, { trigger: 'hover' }); }
            });

            // Toasts
            document.querySelectorAll('.js-toast').forEach(function (el) { new bootstrap.Toast(el, { delay: 5000 }).show(); });
            window.showCopied = function () { bootstrap.Toast.getOrCreateInstance(document.getElementById('copy-toast'), { delay: 1800 }).show(); };
            document.querySelectorAll('[data-copy]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (navigator.clipboard) { navigator.clipboard.writeText(btn.dataset.copy).then(window.showCopied); }
                });
            });

            // Command menu: Ctrl/Cmd + K
            var modalEl = document.getElementById('cmd');
            if (modalEl) {
                var input = document.getElementById('cmd-input');
                var items = Array.prototype.slice.call(modalEl.querySelectorAll('.cmd-item'));
                var empty = document.getElementById('cmd-empty');
                var active = 0;

                function visible() { return items.filter(function (i) { return !i.classList.contains('d-none'); }); }
                function mark() { visible().forEach(function (el, n) { el.classList.toggle('active', n === active); }); }

                document.addEventListener('keydown', function (e) {
                    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                        e.preventDefault();
                        bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    }
                });
                modalEl.addEventListener('shown.bs.modal', function () { input.value = ''; input.dispatchEvent(new Event('input')); input.focus(); });
                input.addEventListener('input', function () {
                    var q = input.value.trim().toLowerCase();
                    items.forEach(function (i) { i.classList.toggle('d-none', q !== '' && i.dataset.label.indexOf(q) === -1); });
                    empty.classList.toggle('d-none', visible().length > 0);
                    active = 0; mark();
                });
                input.addEventListener('keydown', function (e) {
                    var list = visible();
                    if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, list.length - 1); mark(); }
                    if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); mark(); }
                    if (e.key === 'Enter' && list[active]) { e.preventDefault(); list[active].click(); }
                });
                document.getElementById('cmd-logout').addEventListener('click', function () { document.getElementById('logout-form').submit(); });
                modalEl.querySelectorAll('[data-theme]').forEach(function (el) {
                    el.addEventListener('click', function () { bootstrap.Modal.getInstance(modalEl).hide(); });
                });
            }
        })();
    </script>
    @stack('scripts')
</body>
</html>
