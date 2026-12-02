@extends('layouts.public')

@section('title', 'Create account')

@section('body')
<div class="hero min-vh-100 d-flex flex-column">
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
            <a href="{{ route('login') }}" class="btn btn-sm btn-outline-light">Log in</a>
        </div>
    </div>

    <div class="container flex-grow-1 d-flex align-items-center justify-content-center pb-5">
        <div class="w-100" style="max-width: 26rem">
            <div class="text-center mb-4">
                <h1 class="h3 text-white mb-1">Create your account</h1>
                <p class="text-secondary mb-0">Explore the dashboard with a sample website</p>
            </div>

            <div class="card panel">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('register') }}" id="register-form" novalidate>
                        @csrf

                        <div style="position: absolute; left: -9999px;" aria-hidden="true">
                            <label for="contact_me">Leave this empty</label>
                            <input id="contact_me" name="contact_me" type="text" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="mb-3">
                            <label for="name" class="form-label">Full name</label>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="100"
                                   class="form-control @error('name') is-invalid @enderror" required autofocus>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email"
                                   class="form-control @error('email') is-invalid @enderror" required>
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group has-validation">
                                <input id="password" type="password" name="password" autocomplete="new-password"
                                       class="form-control @error('password') is-invalid @enderror" required>
                                <button type="button" class="btn btn-outline-secondary" id="toggle-password" aria-label="Show password" title="Show or hide password"><i data-lucide="eye"></i></button>
                                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="progress mt-2" style="height: 5px" aria-hidden="true"><div class="progress-bar" id="strength-bar" style="width: 0"></div></div>
                            <div class="form-text" id="strength-text">At least 10 characters, with letters and numbers.</div>
                        </div>

                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">Confirm password</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="form-control" required>
                            <div class="invalid-feedback" id="match-error">Passwords do not match.</div>
                        </div>

                        <button class="btn btn-primary w-100" id="register-button">Create account</button>
                    </form>
                </div>
            </div>
            <p class="text-center small text-secondary mt-3 mb-0">Already have an account? <a href="{{ route('login') }}" class="link-light">Log in</a></p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    var pw = document.getElementById('password'), confirmField = document.getElementById('password_confirmation');

    document.getElementById('toggle-password').addEventListener('click', function () {
        var show = pw.type === 'password';
        pw.type = show ? 'text' : 'password';
        this.innerHTML = '<i data-lucide="' + (show ? 'eye-off' : 'eye') + '"></i>';
        if (window.lucide) { lucide.createIcons(); }
    });

    // Password ki taakat (sirf ek andaaza; asli rule server par check hota hai)
    pw.addEventListener('input', function () {
        var v = pw.value, score = 0;
        if (v.length >= 10) { score++; }
        if (v.length >= 14) { score++; }
        if (/[a-z]/i.test(v) && /\d/.test(v)) { score++; }
        if (/[^a-z0-9]/i.test(v)) { score++; }
        var bar = document.getElementById('strength-bar');
        bar.style.width = (score * 25) + '%';
        bar.className = 'progress-bar ' + ['bg-danger', 'bg-danger', 'bg-warning', 'bg-info', 'bg-success'][score];
        document.getElementById('strength-text').textContent = v === '' ? 'At least 10 characters, with letters and numbers.' : ['Too weak', 'Weak', 'Fair', 'Good', 'Strong'][score];
    });

    document.getElementById('register-form').addEventListener('submit', function (e) {
        var mismatch = pw.value !== confirmField.value;
        confirmField.classList.toggle('is-invalid', mismatch);
        if (!this.checkValidity() || mismatch) { e.preventDefault(); this.classList.add('was-validated'); return; }
        var b = document.getElementById('register-button');
        b.disabled = true;
        b.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Creating account...';
    });
</script>
@endpush
