<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Ville;

class VillePolicy
{
    public function update(User $user, Ville $ville): bool
    {
        return $user->id === $ville->user_id;
    }

    public function delete(User $user, Ville $ville): bool
    {
        return $user->id === $ville->user_id;
    }
}
