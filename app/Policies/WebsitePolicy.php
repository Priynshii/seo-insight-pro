<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Website;

class WebsitePolicy
{
    public function viewAny(User $user): bool
    {
        // List query mein bhi client ko sirf uski websites deni hain
        return true;
    }

    public function view(User $user, Website $website): bool
    {
        return $user->isAdmin() || $website->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Website $website): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Website $website): bool
    {
        return $user->isAdmin();
    }
}
