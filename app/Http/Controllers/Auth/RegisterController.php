<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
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

        // role request se kabhi nahi aata (hamesha client). Naya account admin ke approval tak pending rehta hai.
        $user = new User(Arr::only($data, ['name', 'email', 'password']));
        $user->forceFill(['status' => User::STATUS_PENDING])->save();

        return redirect()->route('login')
            ->with('success', 'Account created. An administrator must approve it before you can log in.');
    }

    private function ensureEnabled(): void
    {
        abort_unless(config('services.registration.enabled'), 404);
    }
}
