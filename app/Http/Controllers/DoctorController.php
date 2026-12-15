<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\DoctorFee;
use App\Models\OperationType;
use App\Models\User;
use Hekmatinasser\Verta\Facades\Verta;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DoctorController extends Controller
{
    private const INDEX_FILTER_KEYS = [
        'search',
        'department_id',
        'branch_id',
        'gender',
        'active_status',
        'join_date_from',
        'join_date_to',
        'per_page',
    ];

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Doctor::class);

        $user = $request->user();
        $query = $this->buildIndexQuery($request);

        $statsRow = (clone $query)
            ->reorder()
            ->toBase()
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN active_status = 1 THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN active_status = 0 THEN 1 ELSE 0 END) as inactive,
                SUM(CASE WHEN is_dentist = 1 THEN 1 ELSE 0 END) as dentists,
                SUM(CASE WHEN is_eye_doctor = 1 THEN 1 ELSE 0 END) as eye_doctors
            ')
            ->first();

        $perPage = (int) $request->input('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 20, 50, 100], true) ? $perPage : 15;

        $paginator = $query->orderBy('name')->paginate($perPage)->withQueryString();

        $filters = [];
        foreach (self::INDEX_FILTER_KEYS as $key) {
            $filters[$key] = (string) $request->input($key, '');
        }

        return Inertia::render('Doctors/Index', [
            'doctors' => [
                'data' => collect($paginator->items())
                    ->map(fn (Doctor $doctor) => $this->transformDoctorForIndex($doctor))
                    ->values()
                    ->all(),
                'links' => $paginator->linkCollection()->toArray(),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'from' => $paginator->firstItem(),
                    'to' => $paginator->lastItem(),
                ],
            ],
            'stats' => [
                'active' => (int) ($statsRow->active ?? 0),
                'inactive' => (int) ($statsRow->inactive ?? 0),
                'total' => (int) ($statsRow->total ?? 0),
                'dentists' => (int) ($statsRow->dentists ?? 0),
                'eye_doctors' => (int) ($statsRow->eye_doctors ?? 0),
            ],
            'filters' => $filters,
            'filterOptions' => [
                'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
                'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            ],
            'permissions' => $this->doctorPermissions($user),
            'urls' => [
                'index' => route('doctors.index'),
                'create' => route('doctors.create'),
                'show' => url('/doctors'),
                'edit' => url('/doctors'),
                'destroy' => url('/doctors'),
                'updateStatus' => url('/doctors'),
            ],
        ]);
    }

    public function show(Request $request, Doctor $doctor): Response
    {
        $this->authorize('view', $doctor);

        $doctor->load([
            'department:id,name',
            'branch:id,name',
            'user.roles',
            'fees',
        ]);

        return Inertia::render('Doctors/Show', [
            'doctor' => $this->transformDoctorForShow($doctor),
            'permissions' => [
                'edit' => $request->user()->can('update', $doctor),
                'delete' => $request->user()->can('delete', $doctor),
            ],
            'urls' => [
                'index' => route('doctors.index'),
                'edit' => route('doctors.edit', $doctor),
                'destroy' => route('doctors.destroy', $doctor),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Doctor::class);

        return Inertia::render('Doctors/Create', [
            'mode' => 'create',
            'formData' => $this->buildFormData(),
            'urls' => $this->buildFormUrls(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Doctor::class);

        $validated = $this->validateDoctor($request);
        $data = $this->prepareDoctorData($request, $validated);

        DB::transaction(function () use ($request, $data) {
            $doctor = Doctor::create($data);
            $this->syncDoctorFees($doctor, $request);
        });

        return redirect()
            ->route('doctors.index')
            ->with('success', localize('global.doctor_created_successfully'));
    }

    public function edit(Request $request, Doctor $doctor): Response
    {
        $this->authorize('update', $doctor);

        $doctor->load(['fees']);

        return Inertia::render('Doctors/Edit', [
            'mode' => 'edit',
            'doctor' => $this->transformDoctorForForm($doctor),
            'formData' => $this->buildFormData(),
            'urls' => $this->buildFormUrls($doctor),
        ]);
    }

    public function update(Request $request, Doctor $doctor): RedirectResponse
    {
        $this->authorize('update', $doctor);

        $validated = $this->validateDoctor($request, true);
        $data = $this->prepareDoctorData($request, $validated, $doctor);

        DB::transaction(function () use ($request, $doctor, $data) {
            $doctor->update($data);
            $this->syncDoctorFees($doctor, $request);
        });

        return redirect()
            ->route('doctors.index')
            ->with('success', localize('global.doctor_updated_successfully'));
    }

    public function destroy(Request $request, Doctor $doctor): RedirectResponse
    {
        $this->authorize('delete', $doctor);

        $doctor->delete();

        return redirect()
            ->route('doctors.index')
            ->with('success', localize('global.doctor_deleted_successfully'));
    }

    public function updateStatus(Request $request, Doctor $doctor): RedirectResponse
    {
        $this->authorize('toggleStatus', $doctor);

        $validated = $request->validate([
            'active_status' => 'required|boolean',
        ]);

        $doctor->update(['active_status' => $validated['active_status']]);

        return back()->with('success', localize('global.doctor_updated_successfully'));
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Doctor>
     */
    private function buildIndexQuery(Request $request)
    {
        $query = Doctor::query()->with(['department:id,name', 'branch:id,name', 'opdFee']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('contact_number', 'like', "%{$search}%")
                    ->orWhere('specialization', 'like', "%{$search}%")
                    ->orWhere('qualification', 'like', "%{$search}%")
                    ->orWhere('room_no', 'like', "%{$search}%");
            });
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('gender')) {
            $query->where('gender', $request->gender);
        }

        if ($request->filled('active_status') && in_array($request->active_status, ['0', '1'], true)) {
            $query->where('active_status', $request->active_status === '1');
        }

        if ($request->filled('join_date_from')) {
            try {
                $query->whereDate('join_date', '>=', Verta::parse($request->join_date_from)->datetime());
            } catch (\Throwable) {
                // Ignore invalid jalali date filter input.
            }
        }

        if ($request->filled('join_date_to')) {
            try {
                $query->whereDate('join_date', '<=', Verta::parse($request->join_date_to)->datetime());
            } catch (\Throwable) {
                // Ignore invalid jalali date filter input.
            }
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function transformDoctorForIndex(Doctor $doctor): array
    {
        return [
            'id' => $doctor->id,
            'name' => $doctor->name,
            'qualification' => $doctor->qualification,
            'contact_number' => $doctor->contact_number,
            'department_name' => $doctor->department?->name,
            'branch_name' => $doctor->branch?->name,
            'specialization' => $doctor->specialization,
            'gender' => $doctor->gender,
            'opd_fee' => $this->opdFeeAmount($doctor),
            'active_status' => (bool) $doctor->active_status,
            'is_dentist' => (bool) $doctor->is_dentist,
            'is_nephrologist' => (bool) $doctor->is_nephrologist,
            'is_eye_doctor' => (bool) $doctor->is_eye_doctor,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transformDoctorForShow(Doctor $doctor): array
    {
        $linkedUser = $doctor->user;

        return [
            'id' => $doctor->id,
            'name' => $doctor->name,
            'father_name' => $doctor->father_name,
            'gender' => $doctor->gender,
            'contact_number' => $doctor->contact_number,
            'address' => $doctor->address,
            'specialization' => $doctor->specialization,
            'qualification' => $doctor->qualification,
            'room_no' => $doctor->room_no,
            'opd_fee' => $this->opdFeeAmount($doctor),
            'fees' => $doctor->fees
                ->map(fn (DoctorFee $fee) => [
                    'operation_type' => $fee->operation_type,
                    'operation_type_name' => $fee->isOpd()
                        ? DoctorFee::OPERATION_TYPE_OPD
                        : ($fee->operationTypeRecord()?->name ?? $fee->operation_type),
                    'fee' => $fee->fee,
                ])
                ->values()
                ->all(),
            'join_date' => $doctor->join_date ? verta($doctor->join_date)->format('Y-m-d') : null,
            'active_status' => (bool) $doctor->active_status,
            'is_dentist' => (bool) $doctor->is_dentist,
            'is_nephrologist' => (bool) $doctor->is_nephrologist,
            'is_eye_doctor' => (bool) $doctor->is_eye_doctor,
            'department_name' => $doctor->department?->name,
            'branch_name' => $doctor->branch?->name,
            'linked_user' => $linkedUser ? [
                'id' => $linkedUser->id,
                'name' => trim($linkedUser->name.' '.($linkedUser->last_name ?? '')),
                'email' => $linkedUser->email,
                'roles' => $linkedUser->roles->map(fn ($role) => [
                    'id' => $role->id,
                    'name' => $role->name_dr ?? $role->name,
                ])->values()->all(),
                'permissions' => $linkedUser->getAllPermissions()->map(fn ($permission) => [
                    'id' => $permission->id,
                    'name' => $permission->name_dr ?? $permission->name,
                ])->values()->all(),
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transformDoctorForForm(Doctor $doctor): array
    {
        return [
            'id' => $doctor->id,
            'name' => $doctor->name,
            'father_name' => $doctor->father_name ?? '',
            'gender' => $doctor->gender ?? '',
            'contact_number' => $doctor->contact_number ?? '',
            'address' => $doctor->address ?? '',
            'specialization' => $doctor->specialization ?? '',
            'qualification' => $doctor->qualification ?? '',
            'room_no' => $doctor->room_no ?? '',
            'opd_fee' => (string) $this->opdFeeAmount($doctor),
            'operation_fees' => $doctor->fees
                ->filter(fn (DoctorFee $fee) => ! $fee->isOpd())
                ->map(fn (DoctorFee $fee) => [
                    'operation_type_id' => $fee->operation_type,
                    'fee' => (string) $fee->fee,
                ])
                ->values()
                ->all(),
            'join_date' => $doctor->join_date ? verta($doctor->join_date)->format('Y-m-d') : '',
            'department_id' => $doctor->department_id ? (string) $doctor->department_id : '',
            'user_id' => $doctor->user_id ? (string) $doctor->user_id : '',
            'active_status' => (bool) $doctor->active_status,
            'is_dentist' => (bool) $doctor->is_dentist,
            'is_nephrologist' => (bool) $doctor->is_nephrologist,
            'is_eye_doctor' => (bool) $doctor->is_eye_doctor,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFormData(): array
    {
        return [
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'doctorUsers' => User::query()
                ->where('is_doctor', true)
                ->orderBy('name')
                ->get(['id', 'name', 'last_name', 'email']),
            'genders' => [
                ['value' => 'Male', 'label_key' => 'global.male'],
                ['value' => 'Female', 'label_key' => 'global.female'],
                ['value' => 'Other', 'label_key' => 'global.other'],
            ],
            'operationTypes' => OperationType::query()->orderBy('name')->get(['id', 'name', 'department_id']),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function buildFormUrls(?Doctor $doctor = null): array
    {
        return [
            'index' => route('doctors.index'),
            'store' => route('doctors.store'),
            'update' => $doctor ? route('doctors.update', $doctor) : '',
            'back' => route('doctors.index'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validateDoctor(Request $request, bool $isUpdate = false): array
    {
        return $request->validate([
            'name' => 'required|string|max:191',
            'gender' => 'required|in:Male,Female,Other',
            'contact_number' => 'required|string|max:191',
            'father_name' => 'nullable|string|max:191',
            'address' => 'nullable|string',
            'specialization' => 'nullable|string|max:191',
            'qualification' => 'nullable|string|max:191',
            'room_no' => 'nullable|string|max:191',
            'opd_fee' => 'nullable|numeric|min:0',
            'operation_fees' => 'nullable|array',
            'operation_fees.*.operation_type_id' => 'required_with:operation_fees|integer|exists:operation_types,id',
            'operation_fees.*.fee' => 'nullable|numeric|min:0',
            'join_date' => 'nullable|string',
            'department_id' => 'required|exists:departments,id',
            'user_id' => 'nullable|exists:users,id',
            'active_status' => 'nullable|boolean',
            'is_dentist' => 'nullable|boolean',
            'is_nephrologist' => 'nullable|boolean',
            'is_eye_doctor' => 'nullable|boolean',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepareDoctorData(Request $request, array $data, ?Doctor $doctor = null): array
    {
        $data['branch_id'] = $request->user()->resolveBranchId() ?? $doctor?->branch_id;

        if (! $data['branch_id']) {
            abort(422, localize('global.branch_id_required'));
        }

        $data['active_status'] = $request->boolean('active_status');
        $data['is_dentist'] = $request->boolean('is_dentist');
        $data['is_nephrologist'] = $request->boolean('is_nephrologist');
        $data['is_eye_doctor'] = $request->boolean('is_eye_doctor');

        if ($request->filled('join_date')) {
            try {
                $data['join_date'] = Verta::parse($request->join_date)->datetime();
            } catch (\Throwable) {
                abort(422, localize('global.invalid_date_format'));
            }
        } else {
            $data['join_date'] = null;
        }

        unset($data['opd_fee'], $data['operation_fees']);

        return $data;
    }

    private function opdFeeAmount(Doctor $doctor): float
    {
        if ($doctor->relationLoaded('opdFee') && $doctor->opdFee) {
            return max(0, (float) $doctor->opdFee->fee);
        }

        if ($doctor->relationLoaded('fees')) {
            $opd = $doctor->fees->first(fn (DoctorFee $fee) => $fee->isOpd());

            return max(0, (float) ($opd?->fee ?? 0));
        }

        return DoctorFee::opdFeeForDoctor($doctor->id);
    }

    private function syncDoctorFees(Doctor $doctor, Request $request): void
    {
        $opdFee = max(0, (float) $request->input('opd_fee', 0));

        DoctorFee::query()->updateOrCreate(
            [
                'doctor_id' => $doctor->id,
                'operation_type' => DoctorFee::OPERATION_TYPE_OPD,
            ],
            ['fee' => $opdFee]
        );

        $keepTypes = [DoctorFee::OPERATION_TYPE_OPD];
        $rows = $request->input('operation_fees', []);

        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (! is_array($row) || empty($row['operation_type_id'])) {
                    continue;
                }

                $typeKey = (string) $row['operation_type_id'];
                $fee = max(0, (float) ($row['fee'] ?? 0));

                DoctorFee::query()->updateOrCreate(
                    [
                        'doctor_id' => $doctor->id,
                        'operation_type' => $typeKey,
                    ],
                    ['fee' => $fee]
                );

                $keepTypes[] = $typeKey;
            }
        }

        DoctorFee::query()
            ->where('doctor_id', $doctor->id)
            ->whereNotIn('operation_type', $keepTypes)
            ->delete();
    }

    /**
     * @return array<string, bool>
     */
    private function doctorPermissions(User $user): array
    {
        return [
            'create' => $user->can('create', Doctor::class),
            'edit' => $user->hasRole(['super_admin', 'admin', 'hr'])
                || $user->hasPermissionTo('Doctor.Edit'),
            'delete' => $user->hasRole(['super_admin', 'admin', 'hr'])
                || $user->hasPermissionTo('Doctor.Delete'),
            'toggleStatus' => $user->hasRole(['super_admin', 'admin', 'hr'])
                || $user->hasPermissionTo('Doctor.Edit'),
        ];
    }
}
