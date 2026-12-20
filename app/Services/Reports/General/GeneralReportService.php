<?php

namespace App\Services\Reports\General;

use App\Models\Anesthesia;
use App\Models\Appointment;
use App\Models\Hospitalization;
use App\Models\ICU;
use App\Models\PatientTestRegistration;
use App\Models\MiliteryType;
use App\Models\PhysiotherapyProcedure;
use App\Models\PrescriptionItem;
use App\Models\Relation;
use App\Models\UnderReview;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Builds the data of every "general report" widget.
 *
 * Each widget returns the same table structure (see buildTable()) so a
 * single Blade partial can render all of them:
 *
 *  [
 *    'groups'        => [['key', 'title', 'columns' => [['id', 'name']]]],
 *    'rows'          => [['id', 'name', 'total', 'cells' => [columnId => count]]],
 *    'column_totals' => [columnId => count],
 *    'grand_total'   => int,
 *  ]
 */
class GeneralReportService
{
    /**
     * Patient demographic breakdowns shown as column groups.
     *
     * value:      attribute of the aggregated row holding the raw value
     * label:      attribute holding a human readable name (optional)
     * skip_blank: ignore empty values instead of counting them as "not recorded"
     * fixed:      columns that are always displayed, even with a zero count
     * total_only: one "مجموع" column instead of a value breakdown
     * lookup:    master-table columns (military types, relations)
     */
    private const BREAKDOWNS = [
        'gender' => ['title' => 'global.gender', 'value' => 'gender'],
        'job_category' => ['title' => 'global.job_category', 'value' => 'job_category'],
        // Only one column (مجموع): no separate نظامی / ملکی / متقاعد columns.
        'job_type' => [
            'title' => 'global.job_type',
            'value' => 'job_type',
            'total_only' => true,
        ],
        'patient_type' => [
            'title' => 'global.general_report_registration_type',
            'value' => 'patient_type',
            'skip_blank' => true,
            'allowed' => ['0', '1', '2', '3', '4'],
            'fixed' => [
                '0' => 'global.mod',
                '1' => 'global.recipient',
                '2' => 'global.family',
                '3' => 'global.extraordinary',
                '4' => 'global.vip',
            ],
        ],
        'clinic_type' => [
            'title' => 'global.clinic_type',
            'value' => 'clinic_type',
            'skip_blank' => true,
            'allowed' => ['hospital', 'clinic'],
            'fixed' => [
                'hospital' => 'global.hospital',
                'clinic' => 'global.clinic',
            ],
        ],
        'militery_type' => [
            'title' => 'global.militery_types',
            'value' => 'militery_type_id',
            'label' => 'militery_type_name',
            'skip_blank' => true,
            'lookup' => 'militery_type',
        ],
        'relation' => [
            'title' => 'global.relation',
            'value' => 'relation_id',
            'label' => 'relation_name',
            'skip_blank' => true,
            'lookup' => 'relation',
        ],
        'commanded_by' => [
            'title' => 'global.commanded_by',
            'value' => 'commanded_by',
            'label' => 'commanded_by',
            'skip_blank' => true,
        ],
    ];

    /** @var array<int, string>|null */
    private ?array $militeryTypeNames = null;

    /** @var array<int, string>|null */
    private ?array $relationNames = null;

    /**
     * Widget keys in display order.
     *
     * @return list<string>
     */
    public function widgetKeys(): array
    {
        return array_keys(config('general_report.widgets', []));
    }

    /**
     * Build the data of the requested widgets.
     *
     * @param  list<string>  $widgets
     * @return array<string, array>  widget key => table structure
     */
    public function build(GeneralReportFilters $filters, array $widgets, bool $refresh = false): array
    {
        $result = [];

        foreach ($this->widgetKeys() as $widget) {
            if (! in_array($widget, $widgets, true)) {
                continue;
            }

            $result[$widget] = $this->remember(
                $widget,
                $filters,
                $refresh,
                fn () => $this->buildWidget($widget, $filters),
            );
        }

        return $result;
    }

    /**
     * Column header of the first column (department / medicine / test).
     */
    public function rowLabelKey(string $widget): string
    {
        return match ($widget) {
            'prescriptions' => 'global.medicine',
            'patient-test-registrations' => 'global.test_name',
            default => 'global.department',
        };
    }

    /**
     * Apply what the user trimmed on screen to a table, so an export contains
     * exactly the visible report: hidden columns, removed rows and the minimum
     * row total. Row totals keep their original value, like on screen.
     *
     * @param  array{hide?: list<string>, remove?: list<string>, min?: int}  $trim
     */
    public function trim(array $table, array $trim): array
    {
        $hidden = array_flip($trim['hide'] ?? []);
        $removed = array_flip($trim['remove'] ?? []);
        $min = (int) ($trim['min'] ?? 0);

        $groups = [];
        foreach ($table['groups'] as $group) {
            $group['columns'] = array_values(array_filter(
                $group['columns'],
                fn (array $column) => ! isset($hidden[$column['id']]),
            ));

            if ($group['columns'] !== []) {
                $groups[] = $group;
            }
        }

        $rows = array_values(array_filter(
            $table['rows'],
            fn (array $row) => ! isset($removed[(string) ($row['id'] ?? '')]) && $row['total'] >= $min,
        ));

        $columnTotals = [];
        foreach ($groups as $group) {
            foreach ($group['columns'] as $column) {
                $columnTotals[$column['id']] = array_sum(array_map(
                    fn (array $row) => $row['cells'][$column['id']] ?? 0,
                    $rows,
                ));
            }
        }

        return [
            'groups' => $groups,
            'rows' => $rows,
            'column_totals' => $columnTotals,
            'grand_total' => array_sum(array_column($rows, 'total')),
        ];
    }

    private function buildWidget(string $widget, GeneralReportFilters $filters): array
    {
        return match ($widget) {
            'department' => $this->departmentWidget($filters),
            'militery-types' => $this->militeryTypesWidget($filters),
            'hospitalization' => $this->hospitalizationWidget($filters),
            'operations' => $this->operationsWidget($filters),
            'anesthesias' => $this->anesthesiasWidget($filters),
            'icus' => $this->icusWidget($filters),
            'under-reviews' => $this->underReviewsWidget($filters),
            'physiotherapy' => $this->physiotherapyWidget($filters),
            'patient-test-registrations' => $this->patientTestRegistrationsWidget($filters),
            'prescriptions' => $this->prescriptionsWidget($filters),
        };
    }

    /* --------------------------------------------------------------------
     | Widgets
     | ------------------------------------------------------------------ */

    private function departmentWidget(GeneralReportFilters $filters): array
    {
        $query = Appointment::query()
            ->leftJoin('departments', 'appointments.department_id', '=', 'departments.id')
            ->leftJoin('patients', 'appointments.patient_id', '=', 'patients.id');

        $this->joinPatientLookups($query);
        $this->applyScope($query, $filters, 'appointments.created_at', 'appointments.branch_id', 'appointments.department_id');

        return $this->demographicTable($query, 'appointments.department_id', 'departments.name');
    }

    /**
     * Departments x military types matrix.
     */
    private function militeryTypesWidget(GeneralReportFilters $filters): array
    {
        $query = Appointment::query()
            ->leftJoin('departments', 'appointments.department_id', '=', 'departments.id')
            ->leftJoin('patients', 'appointments.patient_id', '=', 'patients.id')
            ->leftJoin('militery_types', 'patients.militery_type_id', '=', 'militery_types.id');

        $this->applyScope($query, $filters, 'appointments.created_at', 'appointments.branch_id', 'appointments.department_id');
        $this->scopePatientsWithRegistrationType($query);

        $rows = $query
            ->select([
                'appointments.department_id as row_id',
                'departments.name as row_name',
                'patients.militery_type_id',
                'militery_types.name as militery_type_name',
            ])
            ->selectRaw('COUNT(*) as count') // aggregate: no fluent equivalent in the query builder
            ->groupBy(
                'appointments.department_id',
                'departments.name',
                'patients.militery_type_id',
                'militery_types.name',
            )
            ->orderBy('departments.name')
            ->get();

        return $this->buildTable($rows, ['militery_type']);
    }

    private function hospitalizationWidget(GeneralReportFilters $filters): array
    {
        // Hospitalizations have no department column: it comes from the linked appointment.
        $query = Hospitalization::query()
            ->leftJoin('appointments', 'hospitalizations.appointment_id', '=', 'appointments.id')
            ->leftJoin('departments', 'appointments.department_id', '=', 'departments.id')
            ->leftJoin('patients', 'hospitalizations.patient_id', '=', 'patients.id');

        $this->joinPatientLookups($query);
        $this->applyScope($query, $filters, 'hospitalizations.created_at', 'hospitalizations.branch_id', 'appointments.department_id');

        return $this->demographicTable($query, 'appointments.department_id', 'departments.name');
    }

    private function operationsWidget(GeneralReportFilters $filters): array
    {
        // An operation is an approved anesthesia request (same base as the Operations module lists).
        $query = $this->anesthesiaBaseQuery($filters)
            ->where('anesthesias.status', 'approved');

        return $this->demographicTable($query, 'appointments.department_id', 'departments.name');
    }

    private function anesthesiasWidget(GeneralReportFilters $filters): array
    {
        return $this->demographicTable(
            $this->anesthesiaBaseQuery($filters),
            'appointments.department_id',
            'departments.name',
        );
    }

    private function icusWidget(GeneralReportFilters $filters): array
    {
        $table = (new ICU)->getTable();

        $query = ICU::query()
            ->leftJoin('appointments', "{$table}.appointment_id", '=', 'appointments.id')
            ->leftJoin('departments', 'appointments.department_id', '=', 'departments.id')
            ->leftJoin('patients', "{$table}.patient_id", '=', 'patients.id');

        $this->joinPatientLookups($query);
        $this->applyScope($query, $filters, "{$table}.created_at", "{$table}.branch_id", 'appointments.department_id');

        return $this->demographicTable($query, 'appointments.department_id', 'departments.name');
    }

    private function underReviewsWidget(GeneralReportFilters $filters): array
    {
        // Under reviews have no department column: it comes from the linked appointment.
        $query = UnderReview::query()
            ->leftJoin('appointments', 'under_reviews.appointment_id', '=', 'appointments.id')
            ->leftJoin('departments', 'appointments.department_id', '=', 'departments.id')
            ->leftJoin('patients', 'under_reviews.patient_id', '=', 'patients.id');

        $this->joinPatientLookups($query);
        $this->applyScope($query, $filters, 'under_reviews.created_at', 'under_reviews.branch_id', 'appointments.department_id');

        return $this->demographicTable($query, 'appointments.department_id', 'departments.name');
    }

    private function physiotherapyWidget(GeneralReportFilters $filters): array
    {
        // Physiotherapy procedures have no patient, department, or branch column:
        // those come from the linked appointment.
        $query = PhysiotherapyProcedure::query()
            ->leftJoin('appointments', 'physiotherapy_procedures.appointment_id', '=', 'appointments.id')
            ->leftJoin('departments', 'appointments.department_id', '=', 'departments.id')
            ->leftJoin('patients', 'appointments.patient_id', '=', 'patients.id');

        $this->joinPatientLookups($query);
        $this->applyScope(
            $query,
            $filters,
            'physiotherapy_procedures.created_at',
            'appointments.branch_id',
            'appointments.department_id',
        );

        return $this->demographicTable($query, 'appointments.department_id', 'departments.name');
    }

    private function patientTestRegistrationsWidget(GeneralReportFilters $filters): array
    {
        $icuTable = (new ICU)->getTable();

        $query = PatientTestRegistration::query()
            ->leftJoin('lab_types', 'patient_test_registrations.lab_type_id', '=', 'lab_types.id')
            ->leftJoin('appointments', function ($join) {
                $join->on('patient_test_registrations.testable_id', '=', 'appointments.id')
                    ->where('patient_test_registrations.testable_type', '=', Appointment::class);
            })
            ->leftJoin('hospitalizations', function ($join) {
                $join->on('patient_test_registrations.testable_id', '=', 'hospitalizations.id')
                    ->where('patient_test_registrations.testable_type', '=', Hospitalization::class);
            })
            ->leftJoin('under_reviews', function ($join) {
                $join->on('patient_test_registrations.testable_id', '=', 'under_reviews.id')
                    ->where('patient_test_registrations.testable_type', '=', UnderReview::class);
            })
            ->leftJoin($icuTable, function ($join) use ($icuTable) {
                $join->on('patient_test_registrations.testable_id', '=', "{$icuTable}.id")
                    ->where('patient_test_registrations.testable_type', '=', ICU::class);
            })
            // The patient is whichever parent record the test belongs to.
            ->leftJoin('patients', 'patients.id', '=', DB::raw(
                "COALESCE(appointments.patient_id, hospitalizations.patient_id, under_reviews.patient_id, {$icuTable}.patient_id)"
            ));

        $this->joinPatientLookups($query);
        $this->applyScope(
            $query,
            $filters,
            'patient_test_registrations.registration_date',
            'patient_test_registrations.branch_id',
        );

        $query->when($filters->departmentId, function (Builder $query, int $departmentId) use ($icuTable) {
            $query->where(function (Builder $department) use ($departmentId, $icuTable) {
                $department
                    ->where('appointments.department_id', $departmentId)
                    ->orWhereIn('hospitalizations.appointment_id', $this->departmentAppointments($departmentId))
                    ->orWhereIn('under_reviews.appointment_id', $this->departmentAppointments($departmentId))
                    ->orWhereIn("{$icuTable}.appointment_id", $this->departmentAppointments($departmentId));
            });
        });

        return $this->demographicTable($query, 'patient_test_registrations.lab_type_id', 'lab_types.name');
    }

    private function prescriptionsWidget(GeneralReportFilters $filters): array
    {
        $query = PrescriptionItem::query()
            ->join('prescriptions', 'prescription_items.prescription_id', '=', 'prescriptions.id')
            ->leftJoin('medicines', 'prescription_items.medicine_id', '=', 'medicines.id')
            ->leftJoin('patients', 'prescriptions.patient_id', '=', 'patients.id')
            ->leftJoin('appointments', 'prescriptions.appointment_id', '=', 'appointments.id');

        $this->joinPatientLookups($query);
        $this->applyScope($query, $filters, 'prescriptions.created_at', 'prescriptions.branch_id', 'appointments.department_id');

        return $this->demographicTable($query, 'prescription_items.medicine_id', 'medicines.name');
    }

    /* --------------------------------------------------------------------
     | Shared query helpers
     | ------------------------------------------------------------------ */

    private function anesthesiaBaseQuery(GeneralReportFilters $filters): Builder
    {
        $query = Anesthesia::query()
            ->leftJoin('appointments', 'anesthesias.appointment_id', '=', 'appointments.id')
            ->leftJoin('departments', 'appointments.department_id', '=', 'departments.id')
            ->leftJoin('patients', 'anesthesias.patient_id', '=', 'patients.id');

        $this->joinPatientLookups($query);
        $this->applyScope($query, $filters, 'anesthesias.created_at', 'anesthesias.branch_id', 'appointments.department_id');

        return $query;
    }

    /**
     * Ids of the appointments of a department (sub-query for records that
     * reach their department only through their appointment).
     */
    private function departmentAppointments(int $departmentId): Builder
    {
        return Appointment::query()->select('id')->where('department_id', $departmentId);
    }

    /**
     * Lookup tables every demographic widget needs (requires "patients").
     */
    private function joinPatientLookups(Builder $query): void
    {
        $query
            ->leftJoin('militery_types', 'patients.militery_type_id', '=', 'militery_types.id')
            ->leftJoin('relations', 'patients.relation_id', '=', 'relations.id');

        $this->scopePatientsWithRegistrationType($query);
    }

    /**
     * General report counts only patients with a registration type (نوع ثبت).
     */
    private function scopePatientsWithRegistrationType(Builder $query): void
    {
        $query->whereNotNull('patients.type');
    }

    /**
     * Apply the date range, branch and department filters to a query.
     *
     * $departmentColumn is optional: the lab widget has its own department
     * filter because a test can belong to several parent types.
     */
    private function applyScope(
        Builder $query,
        GeneralReportFilters $filters,
        string $dateColumn,
        string $branchColumn,
        ?string $departmentColumn = null,
    ): void {
        $query
            ->when($filters->dateFrom, fn (Builder $q, $from) => $q->where($dateColumn, '>=', $from))
            ->when($filters->dateTo, fn (Builder $q, $to) => $q->where($dateColumn, '<=', $to))
            ->when($filters->branchId, fn (Builder $q, int $branch) => $q->where($branchColumn, $branch));

        if ($filters->departmentId !== null && $departmentColumn !== null) {
            $query->where($departmentColumn, $filters->departmentId);
        }
    }

    /**
     * Aggregate a prepared query by row (department/medicine/test) and by every
     * patient demographic, then convert it to the shared table structure.
     */
    private function demographicTable(Builder $query, string $idColumn, string $nameColumn): array
    {
        $commandedBy = DB::raw("NULLIF(TRIM(patients.commanded_by), '')");

        $demographicColumns = [
            'patients.gender',
            'patients.job_category',
            'patients.job_type',
            'patients.type',
            'appointments.clinic_type',
            'patients.militery_type_id',
            'militery_types.name',
            'patients.relation_id',
            'relations.name',
            $commandedBy,
        ];

        $rows = $query
            ->select([
                "{$idColumn} as row_id",
                "{$nameColumn} as row_name",
                'patients.gender',
                'patients.job_category',
                'patients.job_type',
                'patients.type as patient_type',
                'appointments.clinic_type',
                'patients.militery_type_id',
                'militery_types.name as militery_type_name',
                'patients.relation_id',
                'relations.name as relation_name',
            ])
            ->selectRaw("NULLIF(TRIM(patients.commanded_by), '') as commanded_by")
            ->selectRaw('COUNT(*) as count') // aggregate: no fluent equivalent in the query builder
            ->groupBy($idColumn, $nameColumn, ...$demographicColumns)
            ->orderBy($nameColumn)
            ->get();

        return $this->buildTable($rows);
    }

    /* --------------------------------------------------------------------
     | Table building
     | ------------------------------------------------------------------ */

    /**
     * @param  Collection<int, \Illuminate\Database\Eloquent\Model>  $rows
     * @param  list<string>|null  $only  restrict to some breakdown groups
     */
    private function buildTable(Collection $rows, ?array $only = null): array
    {
        $definitions = $only === null
            ? self::BREAKDOWNS
            : array_intersect_key(self::BREAKDOWNS, array_flip($only));

        /** @var array<string, array<string, string>> $labels group => itemKey => label */
        $labels = [];
        $tableRows = [];

        foreach ($rows->groupBy('row_id') as $rowId => $groupRows) {
            // Skip rows with no department / medicine / test id so the table
            // does not show a "نامعلوم" line for unassigned records.
            if ($rowId === null || $rowId === '' || $rowId === 'unknown') {
                continue;
            }

            $first = $groupRows->first();
            $cells = [];

            foreach ($definitions as $groupKey => $definition) {
                if ($definition['total_only'] ?? false) {
                    foreach ($groupRows as $row) {
                        $cells["{$groupKey}:_total"] = ($cells["{$groupKey}:_total"] ?? 0) + (int) $row->count;
                    }

                    continue;
                }

                foreach ($groupRows as $row) {
                    $value = $row->{$definition['value']};
                    if (is_string($value)) {
                        $value = trim($value);
                        if ($value === '') {
                            $value = null;
                        }
                    }

                    if (($definition['skip_blank'] ?? false) && blank($value)) {
                        continue;
                    }

                    if (isset($definition['allowed']) && ! in_array((string) $value, $definition['allowed'], true)) {
                        continue;
                    }

                    $itemKey = $this->itemKey($value);
                    $columnId = "{$groupKey}:{$itemKey}";

                    $cells[$columnId] = ($cells[$columnId] ?? 0) + (int) $row->count;
                    $labels[$groupKey][$itemKey] ??= $this->itemLabel($groupKey, $definition, $row, $value);
                }
            }

            foreach ($definitions as $groupKey => $definition) {
                if (($definition['total_only'] ?? false) || ! ($definition['with_total'] ?? false)) {
                    continue;
                }

                $cells["{$groupKey}:_total"] = $this->groupCellSum($cells, $groupKey);
            }

            $tableRows[] = [
                'id' => $first->row_id,
                'name' => filled($first->row_name) ? $first->row_name : localize('global.general_report_not_recorded'),
                'total' => (int) $groupRows->sum('count'),
                'cells' => $cells,
            ];
        }

        $groups = $this->buildGroups($definitions, $labels);

        $columnTotals = [];
        foreach ($groups as $group) {
            foreach ($group['columns'] as $column) {
                $columnTotals[$column['id']] = array_sum(array_map(
                    fn (array $row) => $row['cells'][$column['id']] ?? 0,
                    $tableRows,
                ));
            }
        }

        return [
            'groups' => $groups,
            'rows' => $tableRows,
            'column_totals' => $columnTotals,
            'grand_total' => array_sum(array_column($tableRows, 'total')),
        ];
    }

    /**
     * @param  array<string, array>  $definitions
     * @param  array<string, array<string, string>>  $labels
     * @return list<array{key: string, title: string, columns: list<array{id: string, name: string}>}>
     */
    private function buildGroups(array $definitions, array $labels): array
    {
        $groups = [];

        foreach ($definitions as $groupKey => $definition) {
            if ($definition['total_only'] ?? false) {
                $groups[] = [
                    'key' => $groupKey,
                    'title' => localize($definition['title']),
                    'columns' => [
                        [
                            'id' => "{$groupKey}:_total",
                            'name' => localize('global.total'),
                        ],
                    ],
                ];

                continue;
            }

            if (isset($definition['fixed'])) {
                $items = array_map(fn (string $key) => localize($key), $definition['fixed']);
            } elseif (isset($definition['lookup'])) {
                $items = $this->lookupColumnLabels($definition['lookup']);
                foreach ($labels[$groupKey] ?? [] as $itemKey => $name) {
                    $items[$itemKey] ??= $name;
                }
                uasort($items, fn (string $a, string $b) => strnatcasecmp($a, $b));
            } else {
                $items = $labels[$groupKey] ?? [];
                uasort($items, fn (string $a, string $b) => strnatcasecmp($a, $b));
            }

            if ($items === []) {
                continue;
            }

            $columns = [];
            foreach ($items as $itemKey => $name) {
                $columns[] = ['id' => "{$groupKey}:{$itemKey}", 'name' => $name];
            }

            if ($definition['with_total'] ?? false) {
                $columns[] = [
                    'id' => "{$groupKey}:_total",
                    'name' => localize('global.total'),
                ];
            }

            $groups[] = [
                'key' => $groupKey,
                'title' => localize($definition['title']),
                'columns' => $columns,
            ];
        }

        return $groups;
    }

    /**
     * Sum of the value columns inside one demographic group (excludes the group total itself).
     *
     * @param  array<string, int>  $cells
     */
    private function groupCellSum(array $cells, string $groupKey): int
    {
        $prefix = "{$groupKey}:";
        $totalId = "{$groupKey}:_total";
        $sum = 0;

        foreach ($cells as $columnId => $count) {
            if ($columnId === $totalId || ! str_starts_with($columnId, $prefix)) {
                continue;
            }

            $sum += (int) $count;
        }

        return $sum;
    }

    private function itemKey(mixed $value): string
    {
        return $value === null || $value === '' ? 'unknown' : (string) $value;
    }

    private function itemLabel(string $groupKey, array $definition, object $row, mixed $value): string
    {
        $labelAttribute = $definition['label'] ?? null;

        if ($labelAttribute && filled($row->{$labelAttribute})) {
            return (string) $row->{$labelAttribute};
        }

        if ($value === null || $value === '') {
            return localize('global.general_report_not_recorded');
        }

        $value = (string) $value;

        if (isset($definition['lookup'])) {
            $resolved = $this->lookupColumnLabels($definition['lookup'])[$value] ?? null;
            if ($resolved !== null) {
                return $resolved;
            }
        }

        return match ($groupKey) {
            'gender' => match ($value) {
                '0' => localize('global.male'),
                '1' => localize('global.female'),
                default => localize('global.general_report_not_recorded'),
            },
            'job_category' => match ($value) {
                '0' => localize('global.military'),
                '1' => localize('global.civilian'),
                default => localize('global.general_report_not_recorded'),
            },
            'job_type' => match ($value) {
                'militant' => localize('global.militant'),
                'civilian' => localize('global.civilian'),
                'retired' => localize('global.retired'),
                default => localize('global.general_report_not_recorded'),
            },
            'patient_type' => match ($value) {
                '0' => localize('global.mod'),
                '1' => localize('global.recipient'),
                '2' => localize('global.family'),
                '3' => localize('global.extraordinary'),
                '4' => localize('global.vip'),
                default => localize('global.general_report_not_recorded'),
            },
            'clinic_type' => match ($value) {
                'hospital' => localize('global.hospital'),
                'clinic' => localize('global.clinic'),
                default => localize('global.general_report_not_recorded'),
            },
            'commanded_by' => $value,
            default => $value,
        };
    }

    /**
     * @return array<string, string>  itemKey => column title
     */
    private function lookupColumnLabels(string $lookup): array
    {
        $names = match ($lookup) {
            'militery_type' => $this->militeryTypeNames(),
            'relation' => $this->relationNames(),
            default => [],
        };

        $items = [];
        foreach ($names as $id => $name) {
            $items[(string) $id] = (string) $name;
        }

        return $items;
    }

    /**
     * @return array<int, string>
     */
    private function militeryTypeNames(): array
    {
        return $this->militeryTypeNames ??= MiliteryType::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function relationNames(): array
    {
        return $this->relationNames ??= Relation::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /* --------------------------------------------------------------------
     | Caching
     | ------------------------------------------------------------------ */

    private function remember(string $widget, GeneralReportFilters $filters, bool $refresh, Closure $callback): array
    {
        $ttl = (int) config('general_report.cache_ttl', 0);

        if ($ttl <= 0) {
            return $callback();
        }

        $key = sprintf('general-report:%s:%s:%s', $widget, current_locale(), $filters->cacheKey());

        if ($refresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, $ttl, $callback);
    }
}
