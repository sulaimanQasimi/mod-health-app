<?php

namespace App\Policies;

use App\Models\ICUProcedureType;
use App\Models\User;

class ICUProcedureTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('IcuProcedureType.Show')
            || $user->hasPermissionTo('Icu.Procedure-show');
    }

    public function view(User $user, ICUProcedureType $type): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('IcuProcedureType.Create');
    }

    public function update(User $user, ICUProcedureType $type): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('IcuProcedureType.Edit')
            || $user->hasPermissionTo('Icu.Procedure-edit');
    }

    public function delete(User $user, ICUProcedureType $type): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('IcuProcedureType.Delete')
            || $user->hasPermissionTo('Icu.Procedure-delete');
    }
}
