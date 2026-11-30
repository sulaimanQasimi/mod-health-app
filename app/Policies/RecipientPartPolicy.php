<?php

namespace App\Policies;

use App\Models\RecipientPart;
use App\Models\User;

class RecipientPartPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('RecipientPart.Show');
    }

    public function view(User $user, RecipientPart $recipientPart): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('RecipientPart.Create');
    }

    public function update(User $user, RecipientPart $recipientPart): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('RecipientPart.Edit');
    }

    public function delete(User $user, RecipientPart $recipientPart): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('RecipientPart.Delete');
    }
}
