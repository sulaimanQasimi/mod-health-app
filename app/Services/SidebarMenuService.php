<?php

namespace App\Services;

use App\Models\User;
use App\Support\DepotRolePermissions;
use Illuminate\Http\Request;

class SidebarMenuService
{
    public function build(Request $request): array
    {
        $user = $request->user();

        if (! $user) {
            return [];
        }

        $items = [
            $this->item('dashboard', 'global.dashboard', 'bx-home', 'dashboard'),
        ];

        if ($user->can('Reception.Show')) {
            $receptionChildren = array_values(array_filter([
                $this->item('scan-code', 'global.scan_qrcode', null, 'scan-code'),
                $user->can('create', \App\Models\Patient::class)
                    ? $this->item('patients-create', 'global.create_patient', null, 'patients.create')
                    : null,
                $this->item('patients-index', 'global.patients_list', null, 'patients.index'),
                $user->can('viewReceptionList', \App\Models\Appointment::class)
                    ? $this->item('appointments-index', 'global.all_appointments', null, 'appointments.index')
                    : null,
                $this->item('patients-report', 'global.reports', null, 'patients.report'),
                $this->item('doctor-performance-report', 'global.user_performance_report', null, 'doctor-performance-report'),
            ]));

            $items[] = $this->group('reception', 'global.reception', 'bx-info-circle', [
                'scan-code',
                'patients.*',
                'appointments.index',
                'appointments.department-report',
                'patients.report',
                'doctor-performance-report',
            ], $receptionChildren);
        }

        if ($user->can('Appointment.Show-own')) {
            $items[] = $this->group('my-appointments', 'global.my_appointments', 'bx-time-five', [
                'appointments.department',
                'appointments.doctor',
                'appointments.completed',
                'appointments.report',
            ], [
                $this->item('appointments-department', 'global.department_appointments', null, 'appointments.department'),
                $this->item('appointments-doctor', 'global.ongoing_appointments', null, 'appointments.doctor'),
                $this->item('appointments-completed', 'global.completed_appointments', null, 'appointments.completed'),
                $this->item('appointments-report', 'global.reports', null, 'appointments.report'),
            ]);
        }

        if ($user->can('Physiotherapy.Show')) {
            $children = [];
            if ($user->can('PhysiotherapyProcedure.Show')) {
                $children[] = $this->item('physiotherapy-procedures', 'global.all_procedures', null, 'physiotherapy-procedures.index');
            }
            if ($user->can('PhysiotherapyProcedure.Show-own')) {
                $children[] = $this->item('physiotherapy-my-procedures', 'global.my_procedures', null, 'physiotherapy-procedures.my-procedures');
            }
            if ($user->can('Physiotherapy.Show-reports')) {
                $children[] = $this->item('physiotherapy-reports', 'global.reports', null, 'physiotherapy-reports.index');
            }
            if ($user->can('PhysiotherapyType.Show')) {
                $children[] = $this->item('physiotherapy-types', 'global.physiotherapy_types', null, 'physiotherapy-types.index');
            }
            if ($children) {
                $items[] = $this->group('physiotherapy', 'global.physiotherapy', 'bx-heart', [
                    'physiotherapy-procedures.*',
                    'physiotherapy-reports.*',
                    'physiotherapy-types.*',
                ], $children);
            }
        }

        if ($user->can('DentistRegistration.Access')) {
            $items[] = $this->group('dentist', 'global.dentist_department', 'dentist', [
                'dentist-registrations.*',
            ], [
                $this->item('dentist-registrations', 'global.dentist_registrations', null, 'dentist-registrations.index'),
            ]);
        }

        if ($user->can('OphthalmologyRegistration.Access')) {
            $items[] = $this->group('ophthalmology', 'global.ophthalmology_department', 'bx-show', [
                'ophthalmology-registrations.*',
                'eye-glasses-orders.*',
            ], [
                $this->item('ophthalmology-registrations', 'global.ophthalmology_registrations', null, 'ophthalmology-registrations.index'),
                $this->item('eye-glasses-orders', 'global.eye_glasses_orders', null, 'eye-glasses-orders.index'),
            ]);
        }

        if ($user->can('NephrologyRegistration.Access')) {
            $items[] = $this->group('nephrology', 'global.nephrology_department', 'nephrology', [
                'nephrology-registrations.*',
                'hemodialysis-sessions.*',
            ], [
                $this->item('nephrology-registrations', 'global.nephrology_registrations', null, 'nephrology-registrations.index'),
                $this->item('hemodialysis-sessions', 'global.hemodialysis', null, 'hemodialysis-sessions.index'),
            ]);
        }

        if ($user->can('Consultation.Show-own')) {
            $items[] = $this->item('consultations', 'global.my_consultations', 'bx-chat', 'consultations.index');
        }

        if ($this->canSeePrescriptionsMenu($user)) {
            $children = [
                $this->item('prescriptions-scan', 'global.scan_prescription', null, 'prescriptions.scan-code'),
                $this->item('prescriptions-index', 'global.undelivered_prescriptions', null, 'prescriptions.index'),
                $this->item('prescriptions-pending-paid', 'global.pending_paid_prescriptions', null, 'prescriptions.pending-paid'),
                $this->item('prescriptions-delivered', 'global.delivered_prescriptions', null, 'prescriptions.delivered'),
            ];
            if ($user->hasRole(['admin', 'super_admin']) || $user->hasActivePharmacyRole(['manager'])) {
                $children[] = $this->item('prescriptions-report', 'global.reports', null, 'prescriptions.report');
            }
            $items[] = $this->group('prescriptions', 'global.prescriptions', 'bx-receipt', [
                'prescriptions.*',
            ], $children);
        }

        if ($this->canSeePharmacyStockMenu($user)) {
            $pharmacyChildren = [];

            if (
                $user->hasRole(['admin', 'super_admin'])
                || $user->can('Pharmacy.Show')
                || $user->can('Pharmacy.Show')
                || $user->hasActivePharmacyRole(['manager'])
            ) {
                $pharmacyChildren[] = $this->item('pharmacies', 'global.pharmacies', null, 'pharmacies.index');
            }

            if (
                $user->hasRole(['admin', 'super_admin'])
                || $user->hasActivePharmacyRole(['manager'])
            ) {
                $pharmacyChildren[] = $this->item('prescription-stocks', 'global.pharmacy_management', null, 'prescription-stocks.index');
            }

            if (
                $user->hasRole(['admin', 'super_admin'])
                || $user->hasActivePharmacyRole(['manager', 'procurement'])
            ) {
                $pharmacyChildren[] = $this->item('pharmacy-fulfillments', 'global.pharmacy_fulfillments', null, 'pharmacy-fulfillments.index');
                $pharmacyChildren[] = $this->item('pharmacy-fulfillments-stock', 'global.pharmacy_stock', null, 'pharmacy-fulfillments.stock');
            }

            if (
                $user->hasRole(['admin', 'super_admin'])
                || $user->hasActivePharmacyRole(['manager'])
            ) {
                $pharmacyChildren[] = $this->item('incomes', 'global.medicine_purchases', null, 'incomes.index');
                $pharmacyChildren[] = $this->item('outcomes', 'global.pharmacy_outcomes', null, 'outcomes.index');
                $pharmacyChildren[] = $this->item('outcomes-report', 'global.pharmacy_outcomes_report', null, 'outcomes.report');
            }

            if (
                $user->hasRole(['admin', 'super_admin'])
                || $user->can('Medicine.Show')
                || $user->hasActivePharmacyRole(['manager', 'procurement', 'staff'])
            ) {
                $pharmacyChildren[] = $this->item('medicine-types', 'global.medicine_types', null, 'medicine-types.index');
            }

            if ($pharmacyChildren !== []) {
                $items[] = $this->group('pharmacies', 'global.pharmacies', 'bx-plus-medical', [
                    'pharmacies.*',
                    'prescription-stocks.*',
                    'pharmacy-fulfillments.*',
                    'pharmacy-stock.*',
                    'incomes.*',
                    'outcomes.*',
                    'medicine-types.*',
                ], $pharmacyChildren);
            }
        }

        if (
            $this->canSeeDepotMenu($user)
            || $user->can('Medicine.Show')
            || $user->hasActivePharmacyRole(['manager', 'procurement', 'staff'])
        ) {
            $items[] = $this->group('inventory', 'global.inventory', 'bx-package', [
                'medicines.*',
                'medicine-types.*',
                'medicine-countries.*',
                'medicine-formulas.*',
                'medicine-gram-mls.*',
                'purchases.*',
                'suppliers.*',
                'stocks.*',
                'stock-movements.*',
                'depot-transfers.*',
                'depots.*',
                'tools.*',
            ], [
                $this->item('inventory-home', 'global.inventory', null, 'medicines.index'),
            ], ['global.inventory']);
        }

        if (
            $user->hasRole(['admin', 'super_admin'])
            || $user->can('Finance.Show')
            || $user->can('Finance.Manage')
        ) {
            $items[] = $this->group('finance', 'global.finance', 'bx-money', [
                'finance.*',
            ], [
                $this->item('finance-invoices', 'global.finance_invoices', null, 'finance.invoices.index'),
            ]);
        }

        if ($user->can('BloodBank.Show')) {
            $items[] = $this->group('blood-bank', 'global.blood_bank', 'bx-donate-blood', [
                'blood-banks.*',
            ], [
                $this->item('blood-bank-dashboard', 'global.blood_bank_dashboard', null, 'blood-banks.dashboard'),
                $this->item('blood-bank-new', 'global.new_blood_requests', null, 'blood-banks.new'),
                $this->item('blood-bank-approved', 'global.approved_blood_requests', null, 'blood-banks.approved'),
                $this->item('blood-bank-delivered', 'global.delivered_blood_requests', null, 'blood-banks.delivered'),
                $this->item('blood-bank-rejected', 'global.rejected_blood_requests', null, 'blood-banks.rejected'),
                $this->item('blood-bank-inventory', 'global.blood_inventory', null, 'blood-banks.inventory'),
                $this->item('blood-bank-movements', 'global.stock_movement_audit', null, 'blood-banks.movements'),
                $this->item('blood-bank-transfers', 'global.blood_branch_transfers', null, 'blood-banks.branch-transfers.index'),
                $this->item('blood-bank-report', 'global.reports', null, 'blood-banks.report'),
            ]);
        }

        if ($user->can('Prosthetics.Show')) {
            $items[] = $this->group('prosthetics', 'global.prosthetics_module', 'bx-body', [
                'prosthetics.*',
            ], [
                $this->item('prosthetics-dashboard', 'global.prosthetics_dashboard', null, 'prosthetics.dashboard'),
                $this->item('prosthetics-referrals', 'global.prosthetics_referrals', null, 'prosthetics.referrals.index'),
                $this->item('prosthetics-cases', 'global.prosthetics_cases', null, 'prosthetics.cases.index'),
                $this->item('prosthetics-catalog', 'global.prosthetics_catalog', null, 'prosthetics.catalog.index'),
                $this->item('prosthetics-stock', 'global.prosthetics_stock', null, 'prosthetics.stock.index'),
                $this->item('prosthetics-reports', 'global.reports', null, 'prosthetics.reports.index'),
            ]);
        }

        if ($user->can('UnderReview.Show')) {
            $items[] = $this->item('under-reviews', 'global.under_review_patients', 'bx-revision', 'under-reviews.index');
        }

        if ($user->can('Hospitalization.Show')) {
            $children = [
                $this->item('hospitalizations', 'global.under_hospitalizations', null, 'hospitalizations.index'),
                $this->item('hospitalizations-discharged', 'global.discharged_hospitalizations', null, 'hospitalizations.discharged'),
            ];
            if ($user->can('manageAny', \App\Models\Room::class)) {
                $children[] = $this->item('hospitalizations-rooms', 'global.room_management', null, 'hospitalizations.room-management');
            }
            $children[] = $this->item('hospitalizations-report', 'global.reports', null, 'hospitalizations.report');
            $items[] = $this->group('hospitalizations', 'global.hospitalizations', 'bx-bed', [
                'hospitalizations.*',
            ], $children);
        }

        if ($user->can('Lab.Show')) {
            $children = [
                $this->item('lab-pending', 'global.pending_tests', null, 'laboratory.results.pending'),
                $this->item('lab-in-progress', 'global.in_progress_tests', null, 'laboratory.results.in-progress'),
                $this->item('lab-completed', 'global.completed_tests', null, 'laboratory.results.completed'),
            ];
            if ($user->can('Laboratory.Show')) {
                $children[] = $this->item('lab-scan', 'global.scan_test', null, 'laboratory.scan');
                $children[] = $this->item('lab-grouped', 'global.grouped_test_results', null, 'laboratory.results.grouped');
                $children[] = $this->item('lab-report', 'global.test_registration_report', null, 'laboratory.registrations.report');
                $children[] = $this->item('lab-report-detailed', 'global.test_registration_report_detailed', null, 'laboratory.registrations.report-detailed');
            }
            $items[] = $this->group('labs', 'global.checkups', 'bx-hard-hat', [
                'laboratory.*',
            ], $children);
        }

        if ($user->can('Icu.Show')) {
            $items[] = $this->group('icus', 'global.icus', 'bx-tv', [
                'icus.*',
            ], [
                $this->item('icus-new', 'global.new_icus', null, 'icus.new'),
                $this->item('icus-approved', 'global.approved_icus', null, 'icus.approved'),
                $this->item('icus-rejected', 'global.rejected_icus', null, 'icus.rejected'),
                $this->item('icus-report', 'global.reports', null, 'icus.report'),
            ]);
        }

        if ($user->can('Pacu.Show')) {
            $items[] = $this->group('pacus', 'global.pacus', 'bx-tv', [
                'pacus.*',
            ], [
                $this->item('pacus-index', 'global.new_pacus', null, 'pacus.index'),
                $this->item('pacus-completed', 'global.completed_pacus', null, 'pacus.completed'),
                $this->item('pacus-report', 'global.reports', null, 'pacus.report'),
            ]);
        }

        if ($user->can('Anesthesia.Show')) {
            $items[] = $this->group('anesthesias', 'global.anesthesias', 'bx-first-aid', [
                'anesthesias.*',
            ], [
                $this->item('anesthesias-new', 'global.new_anesthesias', null, 'anesthesias.new'),
                $this->item('anesthesias-approved', 'global.approved_anesthesias', null, 'anesthesias.approved'),
                $this->item('anesthesias-rejected', 'global.rejected_anesthesias', null, 'anesthesias.rejected'),
                $this->item('anesthesias-report', 'global.reports', null, 'anesthesias.report'),
            ]);
        }

        if ($user->can('Operation.Show')) {
            $items[] = $this->group('operations', 'global.operations', 'bx-cut', [
                'operations.*',
            ], [
                $this->item('operations-new', 'global.new_operations', null, 'operations.new'),
                $this->item('operations-approved', 'global.approved_operations', null, 'operations.approved'),
                $this->item('operations-reserved', 'global.reserved_operations', null, 'operations.reserved'),
                $this->item('operations-completed', 'global.completed_operations', null, 'operations.completed'),
                $this->item('operations-report', 'global.reports', null, 'operations.report'),
            ]);
        }

        if ($user->hasRole(['admin', 'super_admin']) || $user->can('Report.Show')) {
            $items[] = $this->item('general-report', 'global.general_report', 'bx-bar-chart-alt-2', 'reports.general.index');
        }

        if ($user->can('Settings.Show')) {
            $children = [];
            if ($user->can('User.Show')) {
                $children[] = $this->item('users', 'global.users', null, 'users.index');
            }
            if ($user->hasRole(['admin', 'super_admin'])) {
                $children[] = $this->item('doctors', 'global.doctors', null, 'doctors.index');
            }
            if ($user->can('Role.Show')) {
                $children[] = $this->item('roles', 'global.roles', null, 'roles.index');
            }
            if ($user->can('Permission.Show')) {
                $children[] = $this->item('permissions', 'global.permissions', null, 'permissions.index');
            }
            if ($user->hasRole('admin')) {
                $children[] = $this->item('backups-admin', 'Backups', null, 'backups.index');
            }
            if ($user->can('Recipient.Show')) {
                $children[] = $this->item('recipients', 'global.recipients', null, 'recipients.index');
            }
            if ($user->can('RecipientPart.Show')) {
                $children[] = $this->item('recipient-parts', 'global.recipient_parts', null, 'recipient-parts.index');
            }
            if ($user->can('Relation.Show')) {
                $children[] = $this->item('relations', 'global.relations', null, 'relations.index');
            }
            if ($user->hasRole(['admin', 'super_admin']) || $user->can('Unit.Show')) {
                $children[] = $this->item('units', 'global.units', null, 'units.index');
            }
            if ($user->can('Department.Show')) {
                $children[] = $this->item('departments', 'global.departments', null, 'departments.index');
            }
            if ($user->can('Section.Show')) {
                $children[] = $this->item('sections', 'global.sections', null, 'sections.index');
            }
            if (
                $user->can('Floor.Show')
                || $user->can('Room.Show')
                || $user->can('Bed.Show')
            ) {
                $children[] = $this->item(
                    'facility-layout',
                    'global.facility_layout',
                    null,
                    'facility-layout.index',
                );
            }
            $children[] = $this->item('militery-types', 'global.militery_types', null, 'militery-types.index');
            if ($user->can('Icu.Procedure-show')) {
                $children[] = $this->item('procedure-types', 'global.procedure_types', null, 'procedure-types.index');
            }
            if ($user->can('OperationType.Show')) {
                $children[] = $this->item('operation-types', 'global.operation_types', null, 'operation-types.index');
            }
            if ($user->can('MedicineUsageType.Show')) {
                $children[] = $this->item('medicine-usage-types', 'global.medicine_usage_types', null, 'medicine-usage-types.index');
            }
            if ($user->can('FoodType.Show')) {
                $children[] = $this->item('food-types', 'global.food_types', null, 'food-types.index');
            }
            if ($user->can('Disease.Show')) {
                $children[] = $this->item('diseases', 'global.diseases', null, 'diseases.index');
            }
            if ($user->can('Branch.Show')) {
                $children[] = $this->item('branches', 'global.branches', null, 'branches.index');
            }
            if ($user->can('Nurse.Show')) {
                $children[] = $this->item('nurses', 'global.nurses', null, 'nurses.index');
            }
            if ($user->can('VitalSignType.Show')) {
                $children[] = $this->item('vital-sign-types-settings', 'global.vital_sign_types', null, 'vital-sign-types.index');
            }
            if ($user->can('TestType.Show')) {
                $children[] = $this->item('lab-types', 'global.lab_types', null, 'lab-types.index');
            }
            if ($user->hasRole('super_admin')) {
                $children[] = $this->item('backups-super', 'global.backups', null, 'backups.index');
                $children[] = $this->item('activity-logs', 'activity_log.title', null, 'activity-logs.index');
            }
            $items[] = $this->group('settings', 'global.settings', 'bx-cog', [
                'users.*',
                'doctors.*',
                'roles.*',
                'permissions.*',
                'backups.*',
                'activity-logs.*',
                'recipients.*',
                'relations.*',
                'units.*',
                'departments.*',
                'sections.*',
                'facility-layout.*',
                'floors.*',
                'rooms.*',
                'beds.*',
                'militery-types.*',
                'procedure-types.*',
                'operation-types.*',
                'medicine-usage-types.*',
                'food-types.*',
                'diseases.*',
                'branches.*',
                'nurses.*',
                'vital-sign-types.*',
                'lab-types.*',
            ], $children);
        }

        return $items;
    }

    private function item(string $key, string $label, ?string $icon, string $route, ?array $labelParts = null): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'labelParts' => $labelParts,
            'icon' => $icon,
            'route' => $route,
            'href' => route($route),
            'children' => [],
        ];
    }

    private function group(string $key, string $label, string $icon, array $activePatterns, array $children, ?array $labelParts = null): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'labelParts' => $labelParts,
            'icon' => $icon,
            'route' => null,
            'href' => null,
            'activePatterns' => $activePatterns,
            'children' => $children,
        ];
    }

    private function canSeePrescriptionsMenu(User $user): bool
    {
        return $user->hasRole(['admin', 'super_admin'])
            || $user->can('Prescription.Show')
            || $user->hasActivePharmacyRole(['manager', 'staff']);
    }

    private function canSeePharmacyStockMenu(User $user): bool
    {
        return $user->hasRole(['admin', 'super_admin'])
            || $user->can('Pharmacy.Show')
            || $user->can('Pharmacy.Show')
            || $user->hasActivePharmacyRole(['manager', 'procurement', 'staff']);
    }

    private function canSeeDepotMenu(User $user): bool
    {
        if ($user->hasRole(['admin', 'super_admin'])) {
            return true;
        }

        return $user->activeDepots()->exists() || $user->hasAnySpatieDepotPermission();
    }

    private function userCanDepotMenuAction(User $user, string $action): bool
    {
        if ($user->hasRole(['admin', 'super_admin'])) {
            return true;
        }

        return $user->canPerformDepotActionOnAny($action);
    }

    private function canSeeDepotRequestsMenu(User $user): bool
    {
        if ($user->hasRole(['admin', 'super_admin'])) {
            return true;
        }

        return $this->userCanDepotMenuAction($user, DepotRolePermissions::ACTION_REQUEST_CREATE)
            || $this->userCanDepotMenuAction($user, DepotRolePermissions::ACTION_REQUEST_APPROVE)
            || $this->userCanDepotMenuAction($user, DepotRolePermissions::ACTION_REQUEST_FULFILL)
            || $this->userCanDepotMenuAction($user, DepotRolePermissions::ACTION_VIEW);
    }
}
