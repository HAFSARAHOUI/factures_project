<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Groupe;

class GroupePolicy
{
    public function update(User $user, Groupe $groupe): bool
    {
        return $user->id === $groupe->user_id;
    }

    public function delete(User $user, Groupe $groupe): bool
    {
        return $user->id === $groupe->user_id;
    }
}
