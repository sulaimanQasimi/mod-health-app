<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Department;
use App\Models\LabType;
use App\Models\LabTestParameter;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/**
 * LabTypeController
 *
 * Handles both web and API requests for lab types management.
 */
class LabTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = $this->scopedQuery($request)->with(['category', 'department', 'branch']);

        if ($request->filled('status')) {
            if ($request->status === 'deleted') {
                $query->onlyTrashed();
            } elseif ($request->status === 'active') {
                $query->whereNull('deleted_at');
            }
        } else {
            $query->whereNull('deleted_at');
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhereHas('category', function ($categoryQuery) use ($search) {
                        $categoryQuery->where('name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('department', function ($departmentQuery) use ($search) {
                        $departmentQuery->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        $query->orderByDesc('is_primary')->orderBy('name');

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'data' => $query->get(),
            ]);
        }

        $labTypes = $query->paginate(20)->appends($request->query());
        $categories = Cache::remember('lab_types_categories', 300, function () {
            return Category::select('id', 'name')->orderBy('name')->get();
        });
        $departments = $this->departmentsForUser($request->user());

        return view('pages.lab_types.index', compact('labTypes', 'categories', 'departments'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $categories = Cache::remember('lab_types_categories', 300, function () {
            return Category::select('id', 'name')->orderBy('name')->get();
        });
        $departments = $this->departmentsForUser($request->user());

        return view('pages.lab_types.create', compact('categories', 'departments'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $this->validateLabType($request);
        $this->clearOtherPrimaryIfNeeded($data);

        $labType = LabType::create($data);
        $labType->load(['category', 'department', 'branch']);

        Cache::forget('lab_types_categories');
        Cache::forget('lab_types_select');

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => localize('global.lab_type_created_successfully'),
                'data' => $labType,
            ], 201);
        }

        return redirect()->route('lab_types.index')->with('success', localize('global.lab_type_created_successfully.'));
    }

    /**
     * Display the specified resource (API).
     */
    public function show(Request $request, LabType $labType)
    {
        $this->ensureLabTypeAccess($labType);
        $labType->load(['category', 'department', 'branch', 'directLabTestParameters']);

        return response()->json([
            'success' => true,
            'data' => $labType,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, LabType $labType)
    {
        $this->ensureLabTypeAccess($labType);

        $categories = Cache::remember('lab_types_categories', 300, function () {
            return Category::select('id', 'name')->orderBy('name')->get();
        });
        $departments = $this->departmentsForUser($request->user());

        return view('pages.lab_types.edit', compact('labType', 'categories', 'departments'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, LabType $labType)
    {
        $this->ensureLabTypeAccess($labType);

        $data = $this->validateLabType($request, $labType);
        $this->clearOtherPrimaryIfNeeded($data, $labType->id);

        $labType->update($data);

        if ($request->wantsJson() || $request->is('api/*')) {
            if ($request->has('parameters')) {
                $parameters = json_decode($request->parameters, true) ?: [];
                $deletedParameterIds = json_decode($request->deleted_parameter_ids ?? '[]', true) ?: [];

                if (! empty($deletedParameterIds)) {
                    LabTestParameter::whereIn('id', $deletedParameterIds)->delete();
                }

                foreach ($parameters as $parameterData) {
                    if (isset($parameterData['id'])) {
                        LabTestParameter::where('id', $parameterData['id'])
                            ->update([
                                'parameter_name' => $parameterData['parameter_name'],
                                'unit' => $parameterData['unit'] ?? null,
                                'normal_range' => $parameterData['normal_range'] ?? null,
                            ]);
                    } else {
                        LabTestParameter::create([
                            'lab_type_id' => $labType->id,
                            'parameter_name' => $parameterData['parameter_name'],
                            'unit' => $parameterData['unit'] ?? null,
                            'normal_range' => $parameterData['normal_range'] ?? null,
                        ]);
                    }
                }
            }
        }

        $labType->load(['category', 'department', 'branch', 'directLabTestParameters']);

        Cache::forget('lab_types_categories');
        Cache::forget('lab_types_select');

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => localize('global.lab_type_updated_successfully'),
                'data' => $labType,
            ]);
        }

        return redirect()->route('lab_types.index')->with('success', localize('global.lab_type_updated_successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, LabType $labType)
    {
        $this->ensureLabTypeAccess($labType);
        $labType->delete();

        Cache::forget('lab_types_categories');
        Cache::forget('lab_types_select');

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => localize('global.lab_type_deleted_successfully'),
            ]);
        }

        return redirect()->route('lab_types.index')->with('success', localize('global.lab_type_deleted_successfully.'));
    }

    /**
     * Restore the specified resource from storage.
     */
    public function restore(Request $request, $id)
    {
        $labType = LabType::withTrashed()->findOrFail($id);
        $this->ensureLabTypeAccess($labType);
        $labType->restore();

        Cache::forget('lab_types_categories');
        Cache::forget('lab_types_select');

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => localize('global.lab_type_restored_successfully'),
            ]);
        }

        return redirect()->route('lab_types.index')->with('success', localize('global.lab_type_restored_successfully.'));
    }

    /**
     * Get lab types for select dropdown (API)
     */
    public function getLabTypesForSelect(Request $request)
    {
        try {
            $labTypes = $this->scopedQuery($request)
                ->select('id', 'name', 'department_id', 'is_primary')
                ->orderByDesc('is_primary')
                ->orderBy('name')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $labTypes,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch lab types',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function scopedQuery(Request $request)
    {
        $user = $request->user() ?? auth()->user();

        if ($user && ($user->hasRole(['super_admin', 'admin']) || $user->can('manage-lab-tests'))) {
            $query = LabType::query();

            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            }

            return $query;
        }

        return LabType::query()->forLaboratoryUser($user);
    }

    private function ensureLabTypeAccess(LabType $labType): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(404);
        }

        if ($user->hasRole(['super_admin', 'admin']) || $user->can('manage-lab-tests')) {
            if ($user->branch_id && (int) $labType->branch_id !== (int) $user->branch_id) {
                abort(404);
            }

            return;
        }

        $accessible = LabType::query()
            ->whereKey($labType->id)
            ->forLaboratoryUser($user)
            ->exists();

        if (! $accessible) {
            abort(404);
        }
    }

    private function branchId(Request $request, ?LabType $labType = null): ?int
    {
        $branchId = $request->user()?->branch_id ?? $labType?->branch_id;

        return $branchId ? (int) $branchId : null;
    }

    /**
     * @return \Illuminate\Support\Collection<int, Department>
     */
    private function departmentsForUser(?User $user)
    {
        $query = Department::query()->orderBy('name');

        if ($user?->branch_id) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($user && ($user->hasRole(['super_admin', 'admin']) || $user->can('manage-lab-tests'))) {
            return $query->get(['id', 'name']);
        }

        $departmentId = $user?->laboratoryDepartmentId();

        if (! $departmentId) {
            return $query->whereRaw('0 = 1')->get(['id', 'name']);
        }

        return $query->where('id', $departmentId)->get(['id', 'name']);
    }

    private function validateLabType(Request $request, ?LabType $labType = null): array
    {
        $branchId = $this->branchId($request, $labType);
        if (! $branchId) {
            abort(422, 'Branch ID is required. Please contact administrator.');
        }

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('lab_types', 'name')
                    ->where(fn ($query) => $query->where('branch_id', $branchId))
                    ->ignore($labType?->id),
            ],
            'category_id' => 'required|exists:categories,id',
            'department_id' => [
                'required',
                Rule::exists('departments', 'id')->where(fn ($query) => $query->where('branch_id', $branchId)),
            ],
            'is_primary' => 'nullable|boolean',
        ]);

        $data['branch_id'] = $branchId;
        $data['is_primary'] = $request->boolean('is_primary');

        return $data;
    }

    private function clearOtherPrimaryIfNeeded(array $data, ?int $ignoreId = null): void
    {
        if (empty($data['is_primary']) || empty($data['department_id'])) {
            return;
        }

        $query = LabType::query()
            ->where('department_id', $data['department_id'])
            ->where('is_primary', true);

        if (! empty($data['branch_id'])) {
            $query->where('branch_id', $data['branch_id']);
        }

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        $query->update(['is_primary' => false]);
    }

    /**
     * Lab categories management page (under laboratory routes).
     */
    public function categoriesIndex(Request $request)
    {
        $query = Category::query()->withCount('labTypes');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $categories = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('pages.lab_types.categories', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
        ]);

        $category = Category::create($data);
        Cache::forget('lab_types_categories');

        if ($request->wantsJson() || $request->is('api/*') || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => localize('global.category_created_successfully.'),
                'data' => $category,
            ], 201);
        }

        return redirect()
            ->route('lab_types.categories.index')
            ->with('success', localize('global.category_created_successfully.'));
    }

    public function updateCategory(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $category->id,
        ]);

        $category->update($data);
        Cache::forget('lab_types_categories');

        if ($request->wantsJson() || $request->is('api/*') || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => localize('global.category_updated_successfully.'),
                'data' => $category,
            ]);
        }

        return redirect()
            ->route('lab_types.categories.index')
            ->with('success', localize('global.category_updated_successfully.'));
    }

    public function destroyCategory(Request $request, Category $category)
    {
        if ($category->labTypes()->exists()) {
            $message = localize('global.category_cannot_delete_with_lab_types')
                ?: localize('global.category_cannot_delete')
                ?: 'Cannot delete category that has lab types.';

            if ($request->wantsJson() || $request->is('api/*') || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            return redirect()
                ->route('lab_types.categories.index')
                ->with('error', $message);
        }

        $category->delete();
        Cache::forget('lab_types_categories');

        if ($request->wantsJson() || $request->is('api/*') || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => localize('global.category_deleted_successfully.'),
            ]);
        }

        return redirect()
            ->route('lab_types.categories.index')
            ->with('success', localize('global.category_deleted_successfully.'));
    }
}
