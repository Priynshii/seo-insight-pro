@extends('layouts.app')

@section('title', $client->exists ? 'Edit client' : 'Add client')

@section('content')
<h1 class="h4 mb-3">{{ $client->exists ? 'Edit client' : 'Add client' }}</h1>

<div class="card border-0 shadow-sm col-lg-6">
    <div class="card-body">
        <form method="POST" action="{{ $client->exists ? route('admin.clients.update', $client) : route('admin.clients.store') }}">
            @csrf
            @if ($client->exists) @method('PUT') @endif

            @include('partials.input', ['name' => 'name', 'label' => 'Name', 'value' => $client->name])
            @include('partials.input', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $client->email])
            @include('partials.input', ['name' => 'password', 'type' => 'password',
                'label' => $client->exists ? 'New password (leave blank to keep current)' : 'Password (at least 10 characters)'])
            @include('partials.input', ['name' => 'password_confirmation', 'type' => 'password', 'label' => 'Confirm password'])

            <button class="btn btn-primary">Save</button>
            <a href="{{ route('admin.clients.index') }}" class="btn btn-link">Cancel</a>
        </form>
    </div>
</div>
@endsection
