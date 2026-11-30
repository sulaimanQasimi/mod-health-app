<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasReceptionAccess($user)
            || $user->hasPermissionTo('Patient.Show');
    }

    public function view(User $user, Patient $patient): bool
    {
        return $this->belongsToUserBranch($user, $patient)
            && (
                $this->hasReceptionAccess($user)
                || $user->hasPermissionTo('Patient.Show')
            );
    }

    public function create(User $user): bool
    {
        return $user->branch_id
            && (
                $this->hasReceptionAccess($user)
                || $user->hasPermissionTo('Patient.Create')
            );
    }

    public function accessVip(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->can('Patient.Access-vip');
    }

    public function update(User $user, Patient $patient): bool
    {
        if ($patient->isVipRecord() && ! $this->accessVip($user)) {
            return false;
        }

        return $this->belongsToUserBranch($user, $patient)
            && (
                $user->hasRole(['super_admin', 'admin'])
                || $user->hasPermissionTo('Patient.Edit')
            );
    }

    public function delete(User $user, Patient $patient): bool
    {
        if ($patient->isVipRecord() && ! $this->accessVip($user)) {
            return false;
        }

        return $this->belongsToUserBranch($user, $patient)
            && (
                $user->hasRole(['super_admin', 'admin'])
                || $user->hasPermissionTo('Patient.Delete')
            );
    }

    public function restore(User $user, Patient $patient): bool
    {
        return $this->belongsToUserBranch($user, $patient)
            && (
                $user->hasRole(['super_admin', 'admin'])
                || $user->hasPermissionTo('Patient.Restore')
            );
    }

    public function forceDelete(User $user, Patient $patient): bool
    {
        return $this->belongsToUserBranch($user, $patient)
            && (
                $user->hasRole(['super_admin'])
                || $user->hasPermissionTo('Patient.Force-delete')
            );
    }

    public function printCard(User $user, Patient $patient): bool
    {
        return $this->belongsToUserBranch($user, $patient)
            && (
                $user->hasRole(['super_admin', 'admin'])
                || $user->hasPermissionTo('Patient.Print-card')
            );
    }

    public function uploadImage(User $user, Patient $patient): bool
    {
        return $this->belongsToUserBranch($user, $patient)
            && (
                $user->hasRole(['super_admin', 'admin'])
                || $user->hasPermissionTo('Patient.Upload-image')
            );
    }

    private function hasReceptionAccess(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Reception.Show');
    }

    private function belongsToUserBranch(User $user, Patient $patient): bool
    {
        if ($user->hasRole(['super_admin', 'admin'])) {
            return true;
        }

        return (int) $user->branch_id === (int) $patient->branch_id;
    }
}
