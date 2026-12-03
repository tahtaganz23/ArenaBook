<?php

namespace App\Policies;

use App\Models\Court;
use App\Models\User;

class CourtPolicy
{
    public function manage(User $user, Court $court): bool
    {
        $court->loadMissing('venue');

        return $user->isOwner() && $court->venue?->owner_id === $user->id;
    }
}
