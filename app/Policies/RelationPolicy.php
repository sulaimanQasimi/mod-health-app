<?php

namespace App\Policies;

use App\Models\Relation;
use App\Models\User;

class RelationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Relation.Show');
    }

    public function view(User $user, Relation $relation): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Relation.Create');
    }

    public function update(User $user, Relation $relation): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Relation.Edit');
    }

    public function delete(User $user, Relation $relation): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Relation.Delete');
    }
}
