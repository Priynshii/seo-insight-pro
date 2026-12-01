@php
    $navItems = auth()->user()->isAdmin()
        ? [
            ['Overview', 'admin.dashboard', 'layout-dashboard', 'admin.dashboard'],
            ['Clients', 'admin.clients.index', 'users', 'admin.clients.*'],
            ['Websites', 'admin.websites.index', 'globe', 'admin.websites.*'],
            ['Analytics', 'analytics', 'bar-chart-3', 'analytics*'],
        ]
        : [
            ['My websites', 'client.dashboard', 'layout-grid', 'client.dashboard'],
            ['Analytics', 'analytics', 'bar-chart-3', 'analytics*'],
        ];
@endphp
<div class="side-label">{{ auth()->user()->isAdmin() ? 'Admin' : 'Menu' }}</div>
@foreach ($navItems as [$label, $route, $icon, $match])
    <a href="{{ route($route) }}" class="side-link {{ request()->routeIs($match) ? 'active' : '' }}" @if (request()->routeIs($match)) aria-current="page" @endif>
        <i data-lucide="{{ $icon }}"></i> {{ $label }}
    </a>
@endforeach
