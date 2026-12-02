@extends('layouts.app')

@section('title', 'Account settings')

@section('content')
<div class="mb-4">
    <h1 class="h4 mb-1">Account settings</h1>
    <div class="text-secondary small">Manage your profile and password.</div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card panel h-100">
            <div class="card-body">
                <h2 class="h6 fw-semibold mb-3">Profile</h2>
                <form method="POST" action="{{ route('account.profile') }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="100" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email-view">Email</label>
                        <input id="email-view" class="form-control" value="{{ $user->email }}" disabled>
                        <div class="form-text">Your email is your login. Ask an administrator if it must change.</div>
                    </div>
                    <div class="mb-3">
                        <span class="form-label d-block">Role</span>
                        <span class="badge rounded-pill text-bg-secondary">{{ ucfirst($user->role) }}</span>
                    </div>
                    <button class="btn btn-primary">Save profile</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card panel h-100">
            <div class="card-body">
                <h2 class="h6 fw-semibold mb-3">Change password</h2>
                <form method="POST" action="{{ route('account.password') }}">
                    @csrf
                    @method('PUT')
                    @foreach ([
                        ['current_password', 'Current password', 'current-password'],
                        ['password', 'New password (at least 10 characters, letters and numbers)', 'new-password'],
                        ['password_confirmation', 'Confirm new password', 'new-password'],
                    ] as [$field, $label, $autocomplete])
                        <div class="mb-3">
                            <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                            <input id="{{ $field }}" type="password" name="{{ $field }}" autocomplete="{{ $autocomplete }}"
                                   class="form-control @if ($errors->password->has($field)) is-invalid @endif" required>
                            @if ($errors->password->has($field))
                                <div class="invalid-feedback">{{ $errors->password->first($field) }}</div>
                            @endif
                        </div>
                    @endforeach
                    <button class="btn btn-primary">Change password</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
