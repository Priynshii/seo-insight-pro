@extends('layouts.app')

@section('title', $website->exists ? 'Edit website' : 'Add website')

@section('content')
<h1 class="h4 mb-3">{{ $website->exists ? 'Edit website' : 'Add website' }}</h1>

<div class="card border-0 shadow-sm col-lg-6">
    <div class="card-body">
        @if (! $website->exists && $clients->isEmpty())
            <div class="alert alert-info mb-0">
                Add a client first. <a href="{{ route('admin.clients.create') }}">Add client</a>
            </div>
        @else
            <form method="POST" action="{{ $website->exists ? route('admin.websites.update', $website) : route('admin.websites.store') }}">
                @csrf
                @if ($website->exists) @method('PUT') @endif

                @if ($website->exists)
                    <p class="text-secondary">
                        Client: <strong>{{ $website->user->name }}</strong><br>
                        Data source: <strong>{{ $website->isDemo() ? 'Demo (simulated)' : 'Google Search Console' }}</strong><br>
                        <span class="small">These cannot be changed after creation.</span>
                    </p>
                @else
                    <div class="mb-3">
                        <label for="user_id" class="form-label">Client</label>
                        <select id="user_id" name="user_id" class="form-select @error('user_id') is-invalid @enderror">
                            <option value="">Choose a client</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" @selected(old('user_id') == $client->id)>{{ $client->name }} ({{ $client->email }})</option>
                            @endforeach
                        </select>
                        @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="data_source" class="form-label">Data source</label>
                        <select id="data_source" name="data_source" class="form-select @error('data_source') is-invalid @enderror">
                            <option value="">Choose a data source</option>
                            <option value="demo" @selected(old('data_source') === 'demo')>Demo (simulated data)</option>
                            <option value="gsc" @selected(old('data_source') === 'gsc')>Google Search Console (real data)</option>
                        </select>
                        <div class="form-text">This cannot be changed later.</div>
                        @error('data_source') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                @endif

                @include('partials.input', ['name' => 'name', 'label' => 'Website name', 'value' => $website->name])
                @include('partials.input', ['name' => 'url', 'label' => 'URL (https://example.com)', 'type' => 'url', 'value' => $website->url])

                <div class="mb-3">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                        @foreach (['active', 'inactive'] as $status)
                            <option value="{{ $status }}" @selected(old('status', $website->status) === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                    @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <button class="btn btn-primary">Save</button>
                <a href="{{ route('admin.websites.index') }}" class="btn btn-link">Cancel</a>
            </form>
        @endif
    </div>
</div>
@endsection
