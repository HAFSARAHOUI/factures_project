<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Role;

class RolePolicy
{
    public function update(User $user, Role $role): bool
    {
        return $user->id === $role->user_id;
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->id === $role->user_id;
    }
}
