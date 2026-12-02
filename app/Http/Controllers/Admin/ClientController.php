<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(): View
    {
        return view('admin.clients.index', [
            'clients' => User::where('role', User::ROLE_CLIENT)->withCount('websites')->orderByRaw("status = 'pending' desc")->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.clients.form', ['client' => new User]);
    }

    public function store(Request $request): RedirectResponse
    {
        // role request se nahi aata; naya user hamesha client banta hai
        User::create($this->validated($request));

        return redirect()->route('admin.clients.index')->with('success', 'Client added.');
    }

    public function edit(User $client): View
    {
        $this->ensureClient($client);

        return view('admin.clients.form', ['client' => $client]);
    }

    public function update(Request $request, User $client): RedirectResponse
    {
        $this->ensureClient($client);

        $data = $this->validated($request, $client);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $client->update($data);

        return redirect()->route('admin.clients.index')->with('success', 'Client updated.');
    }

    private function ensureClient(User $user): void
    {
        // Is screen se admin accounts edit nahi ho sakte
        abort_unless($user->role === User::ROLE_CLIENT, 404);
    }

    private function validated(Request $request, ?User $client = null): array
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($client)],
            'password' => [$client ? 'nullable' : 'required', 'string', 'min:10', 'confirmed'],
        ]);
    }
}
