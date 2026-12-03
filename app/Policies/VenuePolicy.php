<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Venue;

class VenuePolicy
{
    public function manage(User $user, Venue $venue): bool
    {
        return $user->isOwner() && $venue->owner_id === $user->id;
    }

    public function review(User $user, Venue $venue): bool
    {
        return $user->isAdmin();
    }
}
