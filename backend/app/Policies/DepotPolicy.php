<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Depot;

class DepotPolicy
{
    public function update(User $user, Depot $depot): bool
    {
        return $user->id === $depot->user_id;
    }

    public function delete(User $user, Depot $depot): bool
    {
        return $user->id === $depot->user_id;
    }
}
