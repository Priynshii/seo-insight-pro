@extends('layouts.app')

@section('title', 'Log in')

@section('content')
<div class="row justify-content-center align-items-center" style="min-height: 70vh">
    <div class="col-12 col-sm-9 col-md-6 col-lg-4">
        <div class="text-center mb-4">
            <span class="brand-mark mb-3" style="width: 3rem; height: 3rem; border-radius: .85rem;"><i data-lucide="line-chart" style="width: 1.5rem; height: 1.5rem;"></i></span>
            <h1 class="h3 mb-1">SEO Insight Pro</h1>
            <p class="text-secondary mb-0">Sign in to your account</p>
        </div>

        <div class="card panel">
            <div class="card-body p-4">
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
