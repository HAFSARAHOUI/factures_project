<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Taxe;

class TaxePolicy
{
    public function update(User $user, Taxe $taxe): bool
    {
        return $user->id === $taxe->user_id;
    }

    public function delete(User $user, Taxe $taxe): bool
    {
        return $user->id === $taxe->user_id;
    }
}
