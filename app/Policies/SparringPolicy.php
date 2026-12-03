<?php

namespace App\Policies;

use App\Models\Sparring;
use App\Models\User;

class SparringPolicy
{
    public function respondRequest(User $user, Sparring $sparring): bool
    {
        return $user->isPlayer()
            && $sparring->isCreator($user)
            && $sparring->isOpen();
    }

    public function close(User $user, Sparring $sparring): bool
    {
        return $user->isPlayer()
            && $sparring->isCreator($user)
            && $sparring->status === Sparring::STATUS_MATCHED;
    }
}
