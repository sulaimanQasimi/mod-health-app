<?php

namespace App\Policies;

use App\Models\Pharmacy;
use App\Models\User;

class PharmacyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Pharmacy.Show');
    }

    public function view(User $user, Pharmacy $pharmacy): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Pharmacy.Show');
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Pharmacy.Create');
    }

    public function update(User $user, Pharmacy $pharmacy): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Pharmacy.Edit');
    }

    public function delete(User $user, Pharmacy $pharmacy): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Pharmacy.Delete');
    }

    public function manageUsers(User $user, Pharmacy $pharmacy): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Pharmacy.Manage-users');
    }
}
