<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ApprovalController extends Controller
{
    public function approve(User $client): RedirectResponse
    {
        abort_unless($client->role === User::ROLE_CLIENT, 404);

        if ($client->status !== User::STATUS_ACTIVE) {
            DB::transaction(function () use ($client) {
                $client->forceFill(['status' => User::STATUS_ACTIVE])->save();

                // Naye client ko khali dashboard na dikhe (simulated data, label ke saath)
                if (! $client->websites()->exists()) {
                    $client->websites()->create([
                        'name' => 'Sample Store',
                        'url' => 'https://sample-store.example/',
                        'data_source' => 'demo',
                    ]);
                }
            });
        }

        return back()->with('success', $client->name.' was approved.');
    }

    public function reject(User $client): RedirectResponse
    {
        abort_unless($client->role === User::ROLE_CLIENT && $client->status === User::STATUS_PENDING, 404);

        $client->forceFill(['status' => User::STATUS_REJECTED])->save();

        return back()->with('success', $client->name.' was rejected.');
    }
}
