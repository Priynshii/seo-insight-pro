@extends('layouts.app')

@section('title', 'Admin')

@section('content')
<h1 class="h4 mb-4">Admin overview</h1>

<div class="row g-3">
    <div class="col-sm-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-secondary small">Clients</div>
                <div class="display-6">{{ $clientCount }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-secondary small">Websites</div>
                <div class="display-6">{{ $websiteCount }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
