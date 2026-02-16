<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Conge;

class CongePolicy
{
    public function update(User $user, Conge $conge): bool
    {
        return $user->id === $conge->user_id;
    }

    public function delete(User $user, Conge $conge): bool
    {
        return $user->id === $conge->user_id;
    }
}
