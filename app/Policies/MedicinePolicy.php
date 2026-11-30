<?php

namespace App\Policies;

use App\Models\Medicine;
use App\Models\User;

class MedicinePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Medicine.Show');
    }

    public function view(User $user, Medicine $medicine): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Medicine.Create');
    }

    public function update(User $user, Medicine $medicine): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Medicine.Edit');
    }

    public function delete(User $user, Medicine $medicine): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Medicine.Delete');
    }
}
