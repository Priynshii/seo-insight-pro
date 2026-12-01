<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Website;
use App\Services\Google\PropertyUri;
use App\Services\Google\SearchConsoleClient;
use App\Services\Google\SearchConsoleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GoogleConnectionController extends Controller
{
    public function show(Website $website, SearchConsoleClient $client): View
    {
        $this->authorizeWebsite($website);

        try {
            $email = $client->account()->email;
            $keyError = null;
        } catch (SearchConsoleException $e) {
            $email = null;
            $keyError = $e->getMessage();
        }

        return view('admin.google.show', [
            'website' => $website,
            'connection' => $website->googleConnection,
            'email' => $email,
            'keyError' => $keyError,
        ]);
    }

    public function save(Request $request, Website $website): RedirectResponse
    {
        $this->authorizeWebsite($website);

        $input = $request->validate(['property_uri' => ['required', 'string', 'max:2048']]);
        $property = PropertyUri::normalize($input['property_uri']);

        if (! PropertyUri::matches($property, $website->url)) {
            throw ValidationException::withMessages([
                'property_uri' => 'This property does not match the website URL ('.$website->url.').',
            ]);
        }

        $connection = $website->googleConnection;

        if ($connection && $connection->property_uri === $property) {
            return back()->with('success', 'No changes.');
        }

        // Purani property ka data nayi property ke saath mix na ho
        if ($connection && ($website->dailyMetrics()->exists() || $website->queryMetrics()->exists() || $website->pageMetrics()->exists())) {
            throw ValidationException::withMessages([
                'property_uri' => 'The property cannot change after data has been imported.',
            ]);
        }

        // Nayi property hamesha "pending": test pass hone se pehle connected nahi
        $website->googleConnection()->updateOrCreate([], [
            'property_uri' => $property,
            'auth_type' => 'service_account',
            'connection_status' => 'pending',
            'last_verified_at' => null,
        ]);

        return back()->with('success', 'Property saved. Now test the connection.');
    }

    public function test(Website $website, SearchConsoleClient $client): RedirectResponse
    {
        $this->authorizeWebsite($website);

        $connection = $website->googleConnection;
        abort_if($connection === null, 404);

        try {
            $level = $client->verifyProperty($connection->property_uri);
        } catch (SearchConsoleException $e) {
            $connection->update(['connection_status' => 'failed', 'last_verified_at' => null]);

            return back()->with('error', $e->getMessage());
        }

        $connection->update(['connection_status' => 'connected', 'last_verified_at' => now()]);

        return back()->with('success', "Connection verified with Google ($level).");
    }

    private function authorizeWebsite(Website $website): void
    {
        Gate::authorize('update', $website);

        // Demo website kabhi Google se connect nahi hoti
        abort_if($website->isDemo(), 404);
    }
}
