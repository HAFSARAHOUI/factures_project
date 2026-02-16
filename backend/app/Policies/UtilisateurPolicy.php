<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Utilisateur;

class UtilisateurPolicy
{
    public function update(User $user, Utilisateur $utilisateur): bool
    {
        return $user->id === $utilisateur->user_id;
    }

    public function delete(User $user, Utilisateur $utilisateur): bool
    {
        return $user->id === $utilisateur->user_id;
    }
}
