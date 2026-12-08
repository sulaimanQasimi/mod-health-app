<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Permissions\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::table('role_has_permissions')->delete();
        DB::table('model_has_permissions')->delete();
        // parent_id references permissions.id; clear it before the wipe.
        DB::table('permissions')->update(['parent_id' => null]);
        DB::table('permissions')->delete();

        $parentIds = [];

        foreach (PermissionCatalog::seedRows() as $row) {
            $permission = Permission::query()->create([
                'name' => $row['name'],
                'name_dr' => $row['name_dr'],
                'name_pa' => $row['name_pa'],
                'guard_name' => 'web',
                'parent_id' => $row['parent'] ? ($parentIds[$row['parent']] ?? null) : null,
            ]);

            if ($row['parent'] === null) {
                $parentIds[$row['name']] = $permission->id;
            }
        }

        $allLeaves = PermissionCatalog::allLeafNames();

        foreach (['super_admin', 'admin'] as $roleName) {
            $role = Role::query()->where('name', $roleName)->first();
            $role?->syncPermissions($allLeaves);
        }

        User::query()->find(1)?->syncPermissions($allLeaves);

        $this->assignSpecialtyRoles($allLeaves);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @param  list<string>  $allLeaves
     */
    private function assignSpecialtyRoles(array $allLeaves): void
    {
        $packs = [
            'cashier' => [
                'Finance.Show',
                'Finance.Manage',
                'Invoice.Pay',
            ],
            'ophthalmologist' => [
                'OphthalmologyRegistration.Access',
                'OphthalmologyRegistration.Show',
                'OphthalmologyRegistration.Create',
                'OphthalmologyRegistration.Edit',
                'OphthalmologyRegistration.Change-status',
                'OphthalmologyRegistration.Upload-images',
            ],
            'ophthalmology-technician' => [
                'OphthalmologyRegistration.Access',
                'OphthalmologyRegistration.Show',
                'OphthalmologyRegistration.Create',
                'OphthalmologyRegistration.Edit',
                'OphthalmologyRegistration.Upload-images',
            ],
            'ophthalmology-receptionist' => [
                'OphthalmologyRegistration.Access',
                'OphthalmologyRegistration.Show',
                'OphthalmologyRegistration.Create',
            ],
            'nurse' => [
                'Nurse.Show',
                'NurseNote.Show',
                'NurseNote.Create',
                'NurseNote.Edit',
                'NursingAssessment.Show',
                'NursingAssessment.Create',
                'NursingAssessment.Edit',
                'NursingAssessment.Print',
                'NutritionCare.Show',
                'NutritionCare.Create',
                'NutritionCare.Edit',
                'DiabetesChart.Show',
                'DiabetesChart.Create',
                'DiabetesChart.Edit',
                'VitalSign.Show',
                'VitalSign.Create',
                'VitalSign.Edit',
                'VitalSignType.Show',
                'VitalSignSchedule.Show',
                'VitalSignSchedule.Create',
                'VitalSignSchedule.Edit',
            ],
            'prescription_issue' => [
                'Prescription.Show',
                'Prescription.Edit',
                'Prescription.Deliver',
                'Pharmacy.Show',
            ],
            'opd-doctor' => [
                'Reception.Show',
                'Patient.Show',
                'Appointment.Show',
                'Appointment.Show-own',
                'Appointment.Edit',
                'Appointment.Update-status',
                'Prescription.Show',
                'Prescription.Create',
                'Prescription.Edit',
                'Consultation.Show-own',
                'Consultation.Create',
                'Diagnosis.Create',
                'Advice.Create',
                'OphthalmologyRegistration.Access',
                'OphthalmologyRegistration.Show',
                'OphthalmologyRegistration.Create',
                'OphthalmologyRegistration.Edit',
                'OphthalmologyRegistration.Change-status',
                'OphthalmologyRegistration.Upload-images',
            ],
            'blood-bank' => [
                'BloodBank.Show',
                'BloodBank.Manage-inventory',
                'BloodBank.Issue',
                'BloodBank.Receive',
                'BloodBank.Request-show',
                'BloodBank.Request-create',
            ],
        ];

        foreach ($packs as $roleName => $permissions) {
            $role = Role::query()->firstOrCreate(
                ['name' => $roleName, 'guard_name' => 'web'],
                ['name_dr' => $roleName, 'name_pa' => null]
            );

            $valid = array_values(array_intersect($permissions, $allLeaves));
            if ($valid !== []) {
                $role->syncPermissions($valid);
            }
        }
    }
}
