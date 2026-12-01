<ul class="nav nav-pills mb-4">
    @foreach (['admin.dashboard' => 'Overview', 'admin.clients.index' => 'Clients', 'admin.websites.index' => 'Websites'] as $route => $label)
        <li class="nav-item">
            <a href="{{ route($route) }}"
               class="nav-link {{ request()->routeIs(str_replace('.index', '.*', $route)) ? 'active' : '' }}">{{ $label }}</a>
        </li>
    @endforeach
</ul>
