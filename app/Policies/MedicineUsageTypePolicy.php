<?php

namespace App\Policies;

use App\Models\MedicineUsageType;
use App\Models\User;

class MedicineUsageTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('MedicineUsageType.Show');
    }

    public function view(User $user, MedicineUsageType $medicineUsageType): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('MedicineUsageType.Create');
    }

    public function update(User $user, MedicineUsageType $medicineUsageType): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('MedicineUsageType.Edit');
    }

    public function delete(User $user, MedicineUsageType $medicineUsageType): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('MedicineUsageType.Delete');
    }
}
