<?php

namespace App\Policies;

use App\Models\DiabetesChart;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DiabetesChartPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin', 'hr', 'nurse', 'doctor']) || 
               $user->hasPermissionTo('DiabetesChart.Show');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, DiabetesChart $diabetesChart): bool
    {
        return $user->hasRole(['super_admin', 'admin', 'hr', 'nurse', 'doctor']) || 
               $user->hasPermissionTo('DiabetesChart.Show');
    }

    /**
     * Determine whether the user can create models.
     * Only users with nurse role or permission can create diabetes charts.
     */
    public function create(User $user): bool
    {
        // Check if user has nurse role or is a nurse
        if ($user->hasRole(['super_admin', 'admin', 'hr', 'nurse']) || 
            $user->hasPermissionTo('DiabetesChart.Create')) {
            return true;
        }

        // Check if user has a nurse profile
        if ($user->nurse) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, DiabetesChart $diabetesChart): bool
    {
        // Super admin and admin can always update
        if ($user->hasRole(['super_admin', 'admin'])) {
            return true;
        }

        // HR can update
        if ($user->hasRole('hr') || $user->hasPermissionTo('DiabetesChart.Edit')) {
            return true;
        }

        // Nurse can update if they are the one who created it or if they have permission
        if ($user->hasRole('nurse') || $user->hasPermissionTo('DiabetesChart.Edit')) {
            return true;
        }

        // Check if user has a nurse profile and can update
        if ($user->nurse && $user->hasPermissionTo('DiabetesChart.Edit')) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, DiabetesChart $diabetesChart): bool
    {
        // Super admin and admin can always delete
        if ($user->hasRole(['super_admin', 'admin'])) {
            return true;
        }

        // HR can delete
        if ($user->hasRole('hr') || $user->hasPermissionTo('DiabetesChart.Delete')) {
            return true;
        }

        // Nurse can delete if they have permission
        if ($user->hasRole('nurse') || $user->hasPermissionTo('DiabetesChart.Delete')) {
            return true;
        }

        // Check if user has a nurse profile and can delete
        if ($user->nurse && $user->hasPermissionTo('DiabetesChart.Delete')) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, DiabetesChart $diabetesChart): bool
    {
        return $user->hasRole(['super_admin', 'admin', 'hr']) || 
               $user->hasPermissionTo('DiabetesChart.Restore');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, DiabetesChart $diabetesChart): bool
    {
        return $user->hasRole(['super_admin', 'admin']) || 
               $user->hasPermissionTo('DiabetesChart.Force-delete');
    }
}