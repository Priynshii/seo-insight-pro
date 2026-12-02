<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        $this->ensureEnabled();

        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureEnabled();

        // Chhupa hua khaana jo sirf bots bharte hain
        if ($request->filled('contact_me')) {
            return redirect()->route('login');
        }

        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        // role request se kabhi nahi aata: naya account hamesha client hota hai
        $user = DB::transaction(function () use ($data) {
            $user = User::create(Arr::only($data, ['name', 'email', 'password']));

            // Khali dashboard na dikhe, isliye ek sample website (simulated data, label ke saath)
            $user->websites()->create([
                'name' => 'Sample Store',
                'url' => 'https://sample-store.example/',
                'data_source' => 'demo',
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('client.dashboard')
            ->with('success', 'Welcome! Your account is ready. A sample website with simulated data was added so you can explore.');
    }

    private function ensureEnabled(): void
    {
        abort_unless(config('services.registration.enabled'), 404);
    }
}
