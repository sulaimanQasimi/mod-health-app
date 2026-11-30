<?php

namespace App\Services;

use App\Models\User;

class DashboardVisibilityService
{
    /**
     * @return array<string, bool>
     */
    public function forUser(User $user): array
    {
        $isAdmin = $user->hasRole(['admin', 'super_admin']);

        $information = $isAdmin || $user->can('Reception.Show');
        $myVisits = $isAdmin || $user->can('Appointment.Show-own');
        $consultations = $isAdmin || $user->can('Consultation.Show-own');
        $hospitalizations = $isAdmin || $user->can('Hospitalization.Show');
        $labs = $isAdmin || $user->can('Lab.Show');
        $icu = $isAdmin || $user->can('Icu.Show');
        $prescriptions = $isAdmin
            || $user->can('Prescription.Show')
            || $user->hasActivePharmacyRole(['manager', 'staff']);
        $operations = $isAdmin || $user->can('Operation.Show');
        $physiotherapy = $isAdmin || $user->can('Physiotherapy.Show');
        $reports = $isAdmin || $user->can('Report.Show');
        $depot = $isAdmin
            || $user->activeDepots()->exists()
            || $user->hasAnySpatieDepotPermission();

        return [
            'today_patients' => $information,
            'emergency_today_patients' => $information,
            'all_patients' => $information,
            'all_appointments' => $information || $myVisits,
            'consultations' => $consultations,
            'hospitalizations' => $hospitalizations,
            'checkups' => $labs,
            'icu' => $icu,
            'ccu' => $hospitalizations,
            'prescriptions' => $prescriptions,
            'operations' => $operations,
            'physiotherapy' => $physiotherapy,
            'depot' => $depot,
            'beds' => $hospitalizations,
            'patients_trend' => $information,
            'appointments_trend' => $information || $myVisits,
            'appointments_by_user' => $information,
            'doctors_activity' => $reports,
            'nurses_activity' => $hospitalizations || $reports,
        ];
    }

    /**
     * @param  array<string, bool>  $visible
     */
    public function needsAny(array $visible, string ...$keys): bool
    {
        foreach ($keys as $key) {
            if (! empty($visible[$key])) {
                return true;
            }
        }

        return false;
    }
}
