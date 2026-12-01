<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Website;
use App\Services\Sync\SyncDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SyncController extends Controller
{
    public function __invoke(Request $request, Website $website, SyncDispatcher $dispatcher): RedirectResponse
    {
        Gate::authorize('update', $website);

        $data = $request->validate(['days' => ['required', 'integer', 'in:7,28,90,480']]);

        if (! $dispatcher->dispatch($website, (int) $data['days'])) {
            return back()->with('error', 'Sync not started. The website must be active and connected, with no sync already in progress.');
        }

        return back()->with('success', 'Sync queued. Refresh this page to see its status.');
    }
}
