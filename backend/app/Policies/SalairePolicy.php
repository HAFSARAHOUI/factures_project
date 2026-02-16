<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Salaire;

class SalairePolicy
{
    public function update(User $user, Salaire $salaire): bool
    {
        return $user->id === $salaire->user_id;
    }

    public function delete(User $user, Salaire $salaire): bool
    {
        return $user->id === $salaire->user_id;
    }
}
