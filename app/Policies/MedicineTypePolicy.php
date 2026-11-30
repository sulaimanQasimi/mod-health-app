<?php

namespace App\Policies;

use App\Models\MedicineType;
use App\Models\User;

class MedicineTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('MedicineType.Show');
    }

    public function view(User $user, MedicineType $medicineType): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('MedicineType.Create');
    }

    public function update(User $user, MedicineType $medicineType): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('MedicineType.Edit');
    }

    public function delete(User $user, MedicineType $medicineType): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('MedicineType.Delete');
    }
}
