<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SEO Insight Pro') | SEO Insight Pro</title>
    @include('partials.head')
</head>
<body>
    @yield('body')

    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1100">
        <div class="toast align-items-center text-bg-dark border-0" id="copy-toast" role="status" aria-live="polite" aria-atomic="true">
            <div class="d-flex"><div class="toast-body">Copied to clipboard</div></div>
        </div>
    </div>

    @include('partials.foot')
    @stack('scripts')
</body>
</html>
