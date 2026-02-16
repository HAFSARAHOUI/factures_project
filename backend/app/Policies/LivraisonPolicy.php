<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Livraison;

class LivraisonPolicy
{
    public function update(User $user, Livraison $livraison): bool
    {
        return $user->id === $livraison->user_id;
    }

    public function delete(User $user, Livraison $livraison): bool
    {
        return $user->id === $livraison->user_id;
    }
}
