<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Reception.Show')
            || $user->hasPermissionTo('Appointment.Show-own');
    }

    /**
     * Reception "all appointments" list — not for my-visits-only users.
     */
    public function viewReceptionList(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Reception.Show');
    }

    public function viewMyVisits(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Appointment.Show-own');
    }

    public function accept(User $user, Appointment $appointment): bool
    {
        return $this->viewMyVisits($user)
            && $this->belongsToUserBranch($user, $appointment)
            && ! $appointment->processed_by;
    }

    public function changeDepartment(User $user, Appointment $appointment): bool
    {
        return $this->viewMyVisits($user)
            && $this->belongsToUserBranch($user, $appointment);
    }

    public function view(User $user, Appointment $appointment): bool
    {
        if (! $this->belongsToUserBranch($user, $appointment)) {
            return false;
        }

        if ($this->viewAny($user)) {
            return true;
        }

        // Clinical staff opening appointment-linked sections from hospitalization / ICU / etc.
        return $user->canUsePrescriptionSection()
            || $user->can('Hospitalization.Show')
            || $user->can('Icu.Show')
            || $user->can('UnderReview.Show')
            || $user->can('Operation.Show')
            || $user->can('Anesthesia.Show')
            || $user->can('Lab.Show')
            || $user->can('BloodBank.Request-show')
            || $user->can('Lab.Register-tests')
            || $user->can('BloodBank.Request-create');
    }

    public function create(User $user): bool
    {
        return $user->branch_id
            && (
                $user->hasRole(['super_admin', 'admin'])
                || $user->hasPermissionTo('Appointment.Create')
            );
    }

    public function updateStatus(User $user, Appointment $appointment): bool
    {
        return $this->belongsToUserBranch($user, $appointment)
            && (
                $user->hasRole(['super_admin', 'admin'])
                || $user->hasPermissionTo('Appointment.Update-status')
            );
    }

    public function complete(User $user, Appointment $appointment): bool
    {
        return $this->belongsToUserBranch($user, $appointment)
            && ! (bool) $appointment->is_completed
            && (int) $appointment->processed_by === (int) $user->id
            && (
                $user->hasRole(['super_admin', 'admin'])
                || $user->hasPermissionTo('Appointment.Update-status')
            );
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $this->belongsToUserBranch($user, $appointment)
            && (
                $user->hasRole(['super_admin', 'admin'])
                || $user->hasPermissionTo('Appointment.Edit')
            );
    }

    public function delete(User $user, Appointment $appointment): bool
    {
        return $this->belongsToUserBranch($user, $appointment)
            && (
                $user->hasRole(['super_admin', 'admin'])
                || $user->hasPermissionTo('Appointment.Delete')
            );
    }

    public function restore(User $user, Appointment $appointment): bool
    {
        return $this->belongsToUserBranch($user, $appointment)
            && (
                $user->hasRole(['super_admin', 'admin'])
                || $user->hasPermissionTo('Appointment.Restore')
            );
    }

    private function belongsToUserBranch(User $user, Appointment $appointment): bool
    {
        if ($user->hasRole(['super_admin', 'admin'])) {
            return true;
        }

        return (int) $user->branch_id === (int) $appointment->branch_id;
    }
}
