<?php

namespace App\Policies;

use App\Models\Unit;
use App\Models\User;

class UnitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Unit.Show');
    }

    public function view(User $user, Unit $unit): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Unit.Create');
    }

    public function update(User $user, Unit $unit): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Unit.Edit');
    }

    public function delete(User $user, Unit $unit): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Unit.Delete');
    }
}
