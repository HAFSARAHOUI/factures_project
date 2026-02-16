<?php

namespace App\Policies;

use App\Models\User;
use App\Models\DocTemplate;

class DocTemplatePolicy
{
    public function update(User $user, DocTemplate $docTemplate): bool
    {
        return $user->id === $docTemplate->user_id;
    }

    public function delete(User $user, DocTemplate $docTemplate): bool
    {
        return $user->id === $docTemplate->user_id;
    }
}
