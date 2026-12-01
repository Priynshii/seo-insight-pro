@extends('layouts.app')

@section('title', 'Google Search Console')

@section('content')
<h1 class="h4 mb-1">Google Search Console</h1>
<p class="text-secondary text-break">{{ $website->name }} · {{ $website->url }}</p>

@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card panel mb-3">
            <div class="card-body">
                @php $status = $connection?->connection_status; @endphp
                <p class="mb-3">
                    Status:
                    @if ($status === 'connected')
                        <span class="badge text-bg-success">Connected</span>
                        <span class="small text-secondary">last verified {{ $connection->last_verified_at?->format('d M Y H:i') }} UTC</span>
                    @elseif ($status === 'failed')
                        <span class="badge text-bg-danger">Test failed</span>
                    @elseif ($status === 'pending')
                        <span class="badge text-bg-warning">Not tested yet</span>
                    @else
                        <span class="badge text-bg-secondary">Not configured</span>
                    @endif
                </p>

                <form method="POST" action="{{ route('admin.google.save', $website) }}">
                    @csrf
                    <label for="property_uri" class="form-label">Property</label>
                    <input id="property_uri" name="property_uri" value="{{ old('property_uri', $connection?->property_uri) }}"
                           class="form-control @error('property_uri') is-invalid @enderror">
                    @error('property_uri') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text mb-3">
                        URL-prefix property: exactly the website URL, ending with /<br>
                        Domain property: sc-domain:example.com
                    </div>
                    <button class="btn btn-primary">Save property</button>
                </form>

                @if ($connection)
                    <form method="POST" action="{{ route('admin.google.test', $website) }}" class="mt-2">
                        @csrf
                        <button class="btn btn-outline-success">Test connection</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card panel">
            <div class="card-body small">
                <h2 class="h6">Service account</h2>
                @if ($email)
                    <p>Add this email in Search Console under Settings, Users and permissions:</p>
                    <code class="text-break">{{ $email }}</code>
                @else
                    <div class="alert alert-warning mb-0">{{ $keyError }}</div>
                @endif
                <p class="text-secondary mt-3 mb-0">Access is read-only. Data import is not part of this screen yet.</p>
            </div>
        </div>
    </div>
</div>
@endsection
