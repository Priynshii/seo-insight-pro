@extends('layouts.public')

@section('title', 'Log in')

@section('body')
<div class="hero min-vh-100 d-flex flex-column">
    <div class="container py-3 d-flex justify-content-between align-items-center">
        <a href="{{ url('/') }}" class="text-white text-decoration-none fw-semibold d-flex align-items-center gap-2">
            <span class="brand-mark"><i data-lucide="line-chart"></i></span> SEO Insight Pro
        </a>
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-light" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Change theme"><i data-lucide="sun-moon"></i></button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><button class="dropdown-item" data-theme="light">Light</button></li>
                <li><button class="dropdown-item" data-theme="dark">Dark</button></li>
                <li><button class="dropdown-item" data-theme="system">System</button></li>
            </ul>
        </div>
    </div>

    <div class="container flex-grow-1 d-flex align-items-center justify-content-center pb-5">
        <div class="w-100" style="max-width: 24rem">
            <div class="text-center mb-4">
                <h1 class="h3 text-white mb-1">Welcome back</h1>
                <p class="text-secondary mb-0">Sign in to your account</p>
            </div>

            <div class="card panel">
                <div class="card-body p-4">
                    @if (session('success'))
                        <div class="alert alert-success small" role="status">{{ session('success') }}</div>
                    @endif
                    <form method="POST" action="{{ route('login') }}" id="login-form" novalidate>
                        @csrf

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username"
                                   class="form-control @error('email') is-invalid @enderror" required autofocus>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group has-validation">
                                <input id="password" type="password" name="password" autocomplete="current-password"
                                       class="form-control @error('password') is-invalid @enderror" required>
                                <button type="button" class="btn btn-outline-secondary" id="toggle-password" aria-label="Show password" title="Show or hide password">
                                    <i data-lucide="eye"></i>
                                </button>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-check mb-3">
                            <input id="remember" type="checkbox" name="remember" value="1" class="form-check-input">
                            <label for="remember" class="form-check-label">Remember me</label>
                        </div>

                        <button class="btn btn-primary w-100" id="login-button">Log in</button>
                    </form>
                </div>
            </div>
            <p class="text-center small text-secondary mt-3 mb-1">
                @if (config('services.registration.enabled'))
                    New here? <a href="{{ route('register') }}" class="link-light">Create an account</a>
                @else
                    Accounts are created by an administrator.
                @endif
            </p>
            <p class="text-center small text-secondary mb-0">Forgot your password? Ask an administrator to reset it.</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('toggle-password').addEventListener('click', function () {
        var field = document.getElementById('password');
        var show = field.type === 'password';
        field.type = show ? 'text' : 'password';
        this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        this.innerHTML = '<i data-lucide="' + (show ? 'eye-off' : 'eye') + '"></i>';
        if (window.lucide) { lucide.createIcons(); }
    });
    document.getElementById('login-form').addEventListener('submit', function (e) {
        if (!this.checkValidity()) { e.preventDefault(); this.classList.add('was-validated'); return; }
        var b = document.getElementById('login-button');
        b.disabled = true;
        b.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Signing in...';
    });
</script>
@endpush
