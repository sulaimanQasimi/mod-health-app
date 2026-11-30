<?php

namespace App\Http\Controllers;

use App\Models\DepotRequest;
use App\Models\DepotRequestItem;
use App\Models\Medicine;
use App\Models\Outcome;
use App\Models\Pharmacy;
use App\Models\PharmacyFulfillment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PharmacyFulfillmentController extends Controller
{
    /**
     * Default fulfillments list to the current Jalali month unless dates are set / cleared.
     *
     * @return array{0: ?string, 1: ?string, 2: bool}
     */
    private function resolveIndexDateFilters(Request $request): array
    {
        if ($request->boolean('all_dates')) {
            return [null, null, false];
        }

        if ($request->filled('date_from') || $request->filled('date_to')) {
            return [
                $request->input('date_from'),
                $request->input('date_to'),
                false,
            ];
        }

        $start = \Hekmatinasser\Verta\Facades\Verta::now()->startMonth();
        $end = \Hekmatinasser\Verta\Facades\Verta::now()->endMonth();

        return [
            $start->format('Y/m/d'),
            $end->format('Y/m/d'),
            true,
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        [$dateFrom, $dateTo, $usingDefaultDates] = $this->resolveIndexDateFilters($request);

        $query = $this->buildIndexQuery($request, $dateFrom, $dateTo);

        $perPage = min(50, max(10, (int) $request->get('per_page', 15)));
        // simplePaginate avoids a second full COUNT(*) query that often 504s on large servers.
        $fulfillments = $query->simplePaginate($perPage)->appends(array_merge(
            $request->query(),
            [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ]
        ));

        $user = Auth::user();
        $userPharmacies = $user->activePharmacies;
        $pharmacies = $user->hasRole(['admin', 'super_admin'])
            ? Pharmacy::orderBy('name')->get(['id', 'name'])
            : null;

        return view('pages.pharmacy_fulfillments.index', compact(
            'fulfillments',
            'pharmacies',
            'userPharmacies',
            'dateFrom',
            'dateTo',
            'usingDefaultDates'
        ));
    }

    /**
     * Build the base query for index/export with all filters applied.
     */
    private function buildIndexQuery(Request $request, ?string $dateFrom = null, ?string $dateTo = null)
    {
        if ($dateFrom === null && $dateTo === null && !$request->boolean('all_dates')) {
            [$dateFrom, $dateTo] = $this->resolveIndexDateFilters($request);
        }

        $user = Auth::user();
        $userPharmacies = $user->activePharmacies;
        $isAdmin = $user->hasRole(['admin', 'super_admin']);

        // Select only list columns + light eager loads (avoid loading full related models).
        $query = PharmacyFulfillment::query()
            ->select([
                'pharmacy_fulfillments.id',
                'pharmacy_fulfillments.medicine_id',
                'pharmacy_fulfillments.unit_type',
                'pharmacy_fulfillments.amount',
                'pharmacy_fulfillments.form_no',
                'pharmacy_fulfillments.date',
                'pharmacy_fulfillments.form',
                'pharmacy_fulfillments.pharmacy_id',
                'pharmacy_fulfillments.depot_id',
                'pharmacy_fulfillments.user_id',
                'pharmacy_fulfillments.created_by',
                'pharmacy_fulfillments.created_at',
            ])
            ->with([
                'medicine:id,name',
                'pharmacy:id,name',
                'depot:id,name',
                'user:id,name,last_name',
                'createdBy:id,name,last_name',
            ]);

        // Scope by pharmacy access first (cheap indexed filter).
        if ($isAdmin) {
            if ($request->filled('pharmacy_id')) {
                $query->where('pharmacy_fulfillments.pharmacy_id', (int) $request->pharmacy_id);
            }
        } elseif ($userPharmacies->isNotEmpty()) {
            $query->whereIn('pharmacy_fulfillments.pharmacy_id', $userPharmacies->pluck('id'));
        } else {
            // Non-admin with no pharmacy must not see global data.
            $query->whereRaw('1 = 0');
        }

        // Global search — prefer indexed columns; medicine name via EXISTS (cheaper than whereHas).
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('pharmacy_fulfillments.form_no', 'like', "%{$search}%")
                    ->orWhere('pharmacy_fulfillments.unit_type', 'like', "%{$search}%")
                    ->orWhereExists(function ($sub) use ($search) {
                        $sub->select(DB::raw(1))
                            ->from('medicines')
                            ->whereColumn('medicines.id', 'pharmacy_fulfillments.medicine_id')
                            ->where('medicines.name', 'like', "%{$search}%")
                            ->whereNull('medicines.deleted_at');
                    });
            });
        }

        if ($request->filled('medicine_id')) {
            $query->where('pharmacy_fulfillments.medicine_id', (int) $request->medicine_id);
        }

        if ($request->filled('unit_type')) {
            $query->where('pharmacy_fulfillments.unit_type', 'like', '%' . $request->unit_type . '%');
        }

        if ($request->filled('form_no')) {
            $query->where('pharmacy_fulfillments.form_no', 'like', '%' . $request->form_no . '%');
        }

        if ($request->filled('amount_from')) {
            $query->where('pharmacy_fulfillments.amount', '>=', $request->amount_from);
        }
        if ($request->filled('amount_to')) {
            $query->where('pharmacy_fulfillments.amount', '<=', $request->amount_to);
        }

        if ($request->filled('user_name')) {
            $name = $request->user_name;
            $query->whereExists(function ($sub) use ($name) {
                $sub->select(DB::raw(1))
                    ->from('users')
                    ->whereColumn('users.id', 'pharmacy_fulfillments.user_id')
                    ->where(function ($uq) use ($name) {
                        $uq->where('users.name', 'like', '%' . $name . '%')
                            ->orWhere('users.last_name', 'like', '%' . $name . '%');
                    });
            });
        }

        if ($request->filled('created_by_name')) {
            $name = $request->created_by_name;
            $query->whereExists(function ($sub) use ($name) {
                $sub->select(DB::raw(1))
                    ->from('users')
                    ->whereColumn('users.id', 'pharmacy_fulfillments.created_by')
                    ->where(function ($uq) use ($name) {
                        $uq->where('users.name', 'like', '%' . $name . '%')
                            ->orWhere('users.last_name', 'like', '%' . $name . '%');
                    });
            });
        }

        // Date range (range compare keeps indexes usable; whereDate() does not).
        if (!empty($dateFrom)) {
            $fromDate = \Hekmatinasser\Verta\Facades\Verta::parse($dateFrom)->datetime()->format('Y-m-d');
            $query->where('pharmacy_fulfillments.date', '>=', $fromDate);
        }
        if (!empty($dateTo)) {
            $toDate = \Hekmatinasser\Verta\Facades\Verta::parse($dateTo)->datetime()->format('Y-m-d');
            $query->where('pharmacy_fulfillments.date', '<=', $toDate);
        }

        $sortBy = safe_sort_column(
            $request->get('sort_by'),
            ['id', 'date', 'amount', 'form_no', 'created_at', 'updated_at'],
            'created_at'
        );
        $sortOrder = safe_sort_order($request->get('sort_order'), 'desc');
        $query->orderBy('pharmacy_fulfillments.' . $sortBy, $sortOrder);

        return $query;
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $user = Auth::user();
        $userPharmacy = $user->activePharmacies()->first();

        // Check if user has a pharmacy assigned
        if (!$userPharmacy) {
            return redirect()->route('pharmacy_fulfillments.index')
                ->with('warning', 'You are not assigned to any pharmacy. Please contact your administrator.');
        }

        $medicines = Medicine::orderBy('name')->get();

        return view('pages.pharmacy_fulfillments.create', compact('medicines', 'userPharmacy'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $userPharmacy = $user->activePharmacies()->first();

        // Check if user has a pharmacy assigned
        if (!$userPharmacy) {
            return redirect()->route('pharmacy_fulfillments.index')
                ->with('warning', 'You are not assigned to any pharmacy. Please contact your administrator.');
        }

        $request->validate([
            'medicine_id' => 'required|exists:medicines,id',
            'unit_type' => 'nullable|string|max:255',
            'amount' => 'required|string|max:191',
            'form_no' => 'required|string|max:191',
            'date' => 'required|string',
            'form' => 'nullable|file|mimes:pdf,PDF|max:10240',
        ]);
        $data = $request->all();
        $data['pharmacy_id'] = $userPharmacy->id;
        $data['user_id'] = $user->id;

        // Handle file upload
        if ($request->hasFile('form')) {
            $file = $request->file('form');
            $filename = time() . '_' . uniqid() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('pharmacy_fulfillments', $filename, 'public');
            $data['form'] = $path;
        }
        if ($data['date']) {
            $data['date'] = \Hekmatinasser\Verta\Facades\Verta::parse($data['date'])->datetime();
        }

        PharmacyFulfillment::create($data);

        return redirect()->route('pharmacy_fulfillments.index')
            ->with('success', localize('global.pharmacy_fulfillment_created_successfully'));
    }

    /**
     * Display the specified resource.
     */
    public function show(PharmacyFulfillment $pharmacyFulfillment)
    {
        // Check if user has access to this fulfillment's pharmacy
        $user = Auth::user();
        $userPharmacies = $user->activePharmacies->pluck('id');

        if (!$user->hasRole('admin') && !$userPharmacies->contains($pharmacyFulfillment->pharmacy_id)) {
            abort(403, 'Unauthorized access');
        }

        $pharmacyFulfillment->load(['medicine', 'pharmacy', 'depot', 'depotRequest', 'user', 'createdBy', 'updatedBy']);

        return view('pages.pharmacy_fulfillments.show', compact('pharmacyFulfillment'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PharmacyFulfillment $pharmacyFulfillment)
    {
        // Check if user has access to this fulfillment's pharmacy
        $user = Auth::user();
        $userPharmacies = $user->activePharmacies->pluck('id');

        if (!$user->hasRole('admin') && !$userPharmacies->contains($pharmacyFulfillment->pharmacy_id)) {
            abort(403, 'Unauthorized access');
        }

        $medicines = Medicine::orderBy('name')->get();
        $userPharmacy = $pharmacyFulfillment->pharmacy;

        return view('pages.pharmacy_fulfillments.edit', compact('pharmacyFulfillment', 'medicines', 'userPharmacy'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PharmacyFulfillment $pharmacyFulfillment)
    {
        // Check if user has access to this fulfillment's pharmacy
        $user = Auth::user();
        $userPharmacies = $user->activePharmacies->pluck('id');

        if (!$user->hasRole('admin') && !$userPharmacies->contains($pharmacyFulfillment->pharmacy_id)) {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'medicine_id' => 'required|exists:medicines,id',
            'unit_type' => 'nullable|string|max:255',
            'amount' => 'required|string|max:191',
            'form_no' => 'required|string|max:191',
            'date' => 'required|string',
            'form' => 'nullable|file|mimes:pdf,PDF|max:10240',
        ]);

        $data = $request->except(['form']);
        if ($data['date']) {
            $data['date'] = \Hekmatinasser\Verta\Facades\Verta::parse($data['date'])->datetime();
        }
        // Handle file upload
        if ($request->hasFile('form')) {
            // Delete old file if exists
            if ($pharmacyFulfillment->form && Storage::disk('public')->exists($pharmacyFulfillment->form)) {
                Storage::disk('public')->delete($pharmacyFulfillment->form);
            }

            $file = $request->file('form');
            $filename = time() . '_' . uniqid() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('pharmacy_fulfillments', $filename, 'public');
            $data['form'] = $path;
        }

        $pharmacyFulfillment->update($data);

        return redirect()->route('pharmacy_fulfillments.index')
            ->with('success', localize('global.pharmacy_fulfillment_updated_successfully'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PharmacyFulfillment $pharmacyFulfillment)
    {
        // Check if user has access to this fulfillment's pharmacy
        $user = Auth::user();
        $userPharmacies = $user->activePharmacies->pluck('id');

        if (!$user->hasRole('admin') && !$userPharmacies->contains($pharmacyFulfillment->pharmacy_id)) {
            abort(403, 'Unauthorized access');
        }

        $pharmacyFulfillment->delete();

        return redirect()->route('pharmacy_fulfillments.index')
            ->with('success', localize('global.pharmacy_fulfillment_deleted_successfully'));
    }

    /**
     * Pharmacy stock (موجودی) = fulfillments income − outcomes table.
     *
     * Easy scalable rule:
     * 1) Page medicines from fulfillments (indexed by pharmacy).
     * 2) Subtract only that page's outcome totals from `outcomes` (integer + indexes).
     * Avoids scanning full prescription history as data grows.
     */
    public function stock(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->hasRole(['admin', 'super_admin']);
        $userPharmacies = $user->activePharmacies()->get(['pharmacies.id', 'pharmacies.name']);

        $pharmacies = $isAdmin
            ? Pharmacy::query()->orderBy('name')->get(['id', 'name'])
            : $userPharmacies->sortBy('name')->values();

        $selectedPharmacyId = $request->filled('pharmacy_id')
            ? (int) $request->pharmacy_id
            : $this->defaultPharmacyIdForStock($pharmacies);

        if ($selectedPharmacyId && ! $isAdmin && ! $userPharmacies->pluck('id')->contains($selectedPharmacyId)) {
            abort(403);
        }

        $stockStats = [
            'medicine_types' => 0,
            'left_in_stock' => 0,
            'low_stock' => 0,
            'out_of_stock' => 0,
            'pending_from_depot' => 0,
        ];

        $medicines = collect();

        if (! $selectedPharmacyId) {
            $stockItems = new LengthAwarePaginator([], 0, 15);

            return view('pages.pharmacy_fulfillments.stock', compact(
                'stockItems',
                'pharmacies',
                'userPharmacies',
                'medicines',
                'selectedPharmacyId',
                'stockStats'
            ));
        }

        $pharmacyId = (int) $selectedPharmacyId;
        $pharmacyName = (string) ($pharmacies->firstWhere('id', $pharmacyId)->name
            ?? Pharmacy::query()->whereKey($pharmacyId)->value('name')
            ?? '');

        $stockStats = $this->pharmacyStockStats($pharmacyId);

        $medicines = Medicine::query()
            ->whereNull('deleted_at')
            ->whereIn('id', function ($query) use ($pharmacyId) {
                $query->select('medicine_id')
                    ->from('pharmacy_fulfillments')
                    ->where('pharmacy_id', $pharmacyId)
                    ->whereNull('deleted_at');
            })
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name']);

        $selectedMedicineId = $request->filled('medicine_id') ? (int) $request->medicine_id : null;
        if ($selectedMedicineId && ! $medicines->contains('id', $selectedMedicineId)) {
            $selectedMedicine = Medicine::query()
                ->whereNull('deleted_at')
                ->whereKey($selectedMedicineId)
                ->first(['id', 'name']);
            if ($selectedMedicine) {
                $medicines = $medicines->prepend($selectedMedicine)->values();
            }
        }

        $perPage = min(50, max(10, (int) $request->get('per_page', 15)));
        $page = max(1, (int) $request->get('page', 1));
        $search = trim((string) $request->get('search', ''));
        $stockStatus = (string) $request->get('stock_status', '');

        $stockItems = $this->paginatePharmacyStock(
            $request,
            $pharmacyId,
            $pharmacyName,
            $search,
            $stockStatus,
            $perPage,
            $page,
            $selectedMedicineId
        );

        return view('pages.pharmacy_fulfillments.stock', compact(
            'stockItems',
            'pharmacies',
            'userPharmacies',
            'medicines',
            'selectedPharmacyId',
            'stockStats'
        ));
    }

    /**
     * Light summary cards for the pharmacy stock page.
     *
     * @return array{medicine_types: int, left_in_stock: int, low_stock: int, out_of_stock: int, pending_from_depot: int}
     */
    private function pharmacyStockStats(int $pharmacyId): array
    {
        $incomeTotal = (int) PharmacyFulfillment::query()
            ->where('pharmacy_id', $pharmacyId)
            ->sum(DB::raw('CAST(amount AS DECIMAL(18,2))'));

        $outcomeTotal = (int) Outcome::query()
            ->where('pharmacy_id', $pharmacyId)
            ->sum('amount');

        $medicineTypes = (int) PharmacyFulfillment::query()
            ->where('pharmacy_id', $pharmacyId)
            ->distinct()
            ->count('medicine_id');

        $stockExpr = 'COALESCE(income.total, 0) - COALESCE(outcome.total, 0)';
        $statusCounts = DB::query()
            ->fromSub($this->pharmacyIncomeByMedicineQuery($pharmacyId), 'income')
            ->leftJoinSub(
                $this->pharmacyOutcomeByMedicineQuery($pharmacyId),
                'outcome',
                'outcome.medicine_id',
                '=',
                'income.medicine_id'
            )
            ->selectRaw("
                SUM(CASE WHEN {$stockExpr} > 0 AND {$stockExpr} <= 10 THEN 1 ELSE 0 END) as low_stock,
                SUM(CASE WHEN {$stockExpr} <= 0 THEN 1 ELSE 0 END) as out_of_stock
            ")
            ->first();

        // Open pharmacy requests not yet received (draft/pending/approved).
        $pendingFromDepot = (int) DepotRequestItem::query()
            ->whereNotNull('medicine_id')
            ->whereHas('depotRequest', function (Builder $query) use ($pharmacyId) {
                $query->where('pharmacy_id', $pharmacyId)
                    ->whereIn('status', [
                        DepotRequest::STATUS_DRAFT,
                        DepotRequest::STATUS_PENDING,
                        DepotRequest::STATUS_APPROVED,
                    ]);
            })
            ->sum('quantity');

        return [
            'medicine_types' => $medicineTypes,
            'left_in_stock' => $incomeTotal - $outcomeTotal,
            'low_stock' => (int) ($statusCounts->low_stock ?? 0),
            'out_of_stock' => (int) ($statusCounts->out_of_stock ?? 0),
            'pending_from_depot' => $pendingFromDepot,
        ];
    }

    /**
     * Paginate stock using indexed fulfillments + outcomes only.
     */
    private function paginatePharmacyStock(
        Request $request,
        int $pharmacyId,
        string $pharmacyName,
        string $search,
        string $stockStatus,
        int $perPage,
        int $page,
        ?int $medicineId = null,
    ): LengthAwarePaginator {
        // Status filters need stock before paging — two small aggregates joined in SQL.
        if (in_array($stockStatus, ['out_of_stock', 'low_stock'], true)) {
            return $this->paginatePharmacyStockByStatus(
                $request,
                $pharmacyId,
                $pharmacyName,
                $search,
                $stockStatus,
                $perPage,
                $medicineId
            );
        }

        $incomeBase = PharmacyFulfillment::query()
            ->join('medicines', 'medicines.id', '=', 'pharmacy_fulfillments.medicine_id')
            ->whereNull('medicines.deleted_at')
            ->where('pharmacy_fulfillments.pharmacy_id', $pharmacyId)
            ->when($medicineId, function (Builder $query) use ($medicineId) {
                $query->where('pharmacy_fulfillments.medicine_id', $medicineId);
            })
            ->when(! $medicineId && $search !== '', function (Builder $query) use ($search) {
                $query->where('medicines.name', 'like', '%'.$search.'%');
            });

        $total = (int) (clone $incomeBase)
            ->selectRaw('COUNT(DISTINCT pharmacy_fulfillments.medicine_id) as aggregate')
            ->value('aggregate');

        $pageRows = (clone $incomeBase)
            ->select([
                'pharmacy_fulfillments.medicine_id',
                'medicines.name as medicine_name',
            ])
            ->selectRaw('SUM(CAST(pharmacy_fulfillments.amount AS DECIMAL(18,2))) as income')
            ->groupBy('pharmacy_fulfillments.medicine_id', 'medicines.name')
            ->orderBy('medicines.name')
            ->forPage($page, $perPage)
            ->get();

        $medicineIds = $pageRows->pluck('medicine_id')->map(fn ($id) => (int) $id)->all();
        $outcomes = $this->pharmacyOutcomeTotals($pharmacyId, $medicineIds);

        $items = $pageRows->map(function ($row) use ($outcomes, $pharmacyName) {
            $medicineId = (int) $row->medicine_id;

            return (object) [
                'medicine_id' => $medicineId,
                'medicine_name' => $row->medicine_name,
                'pharmacy_name' => $pharmacyName,
                'stock' => (float) $row->income - (float) ($outcomes[$medicineId] ?? 0),
            ];
        });

        return new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => array_merge($request->query(), ['pharmacy_id' => $pharmacyId]),
            ]
        );
    }

    /**
     * Low/out-of-stock filters via SQL on aggregated income/outcome (no full table scan of prescriptions).
     */
    private function paginatePharmacyStockByStatus(
        Request $request,
        int $pharmacyId,
        string $pharmacyName,
        string $search,
        string $stockStatus,
        int $perPage,
        ?int $medicineId = null,
    ): LengthAwarePaginator {
        $stockExpr = 'COALESCE(income.total, 0) - COALESCE(outcome.total, 0)';

        $query = DB::query()
            ->fromSub($this->pharmacyIncomeByMedicineQuery($pharmacyId), 'income')
            ->leftJoinSub(
                $this->pharmacyOutcomeByMedicineQuery($pharmacyId),
                'outcome',
                'outcome.medicine_id',
                '=',
                'income.medicine_id'
            )
            ->join('medicines', function ($join) {
                $join->on('medicines.id', '=', 'income.medicine_id')
                    ->whereNull('medicines.deleted_at');
            })
            ->select([
                'income.medicine_id',
                'medicines.name as medicine_name',
            ])
            ->selectRaw('? as pharmacy_name', [$pharmacyName])
            ->selectRaw("{$stockExpr} as stock")
            ->when($medicineId, function ($q) use ($medicineId) {
                $q->where('income.medicine_id', $medicineId);
            })
            ->when(! $medicineId && $search !== '', function ($q) use ($search) {
                $q->where('medicines.name', 'like', '%'.$search.'%');
            })
            ->when($stockStatus === 'out_of_stock', function ($q) use ($stockExpr) {
                $q->whereRaw("{$stockExpr} <= 0");
            })
            ->when($stockStatus === 'low_stock', function ($q) use ($stockExpr) {
                $q->whereRaw("{$stockExpr} > 0 AND {$stockExpr} <= 10");
            })
            ->orderBy('medicines.name');

        return $query
            ->paginate($perPage)
            ->appends(array_merge($request->query(), ['pharmacy_id' => $pharmacyId]));
    }

    /**
     * Income per medicine for one pharmacy (fulfillments received).
     */
    private function pharmacyIncomeByMedicineQuery(int $pharmacyId): Builder
    {
        return PharmacyFulfillment::query()
            ->select('medicine_id')
            ->selectRaw('SUM(CAST(amount AS DECIMAL(18,2))) as total')
            ->where('pharmacy_id', $pharmacyId)
            ->groupBy('medicine_id');
    }

    /**
     * Dispensed totals from the flat `outcomes` table (written when prescriptions are completed).
     *
     * @param  list<int>  $medicineIds
     * @return Collection<int, float|int|string>
     */
    private function pharmacyOutcomeTotals(int $pharmacyId, array $medicineIds): Collection
    {
        if ($medicineIds === []) {
            return collect();
        }

        return $this->pharmacyOutcomeByMedicineQuery($pharmacyId, $medicineIds)
            ->pluck('total', 'medicine_id');
    }

    /**
     * @param  list<int>|null  $medicineIds
     */
    private function pharmacyOutcomeByMedicineQuery(int $pharmacyId, ?array $medicineIds = null): Builder
    {
        return Outcome::query()
            ->select('medicine_id')
            ->selectRaw('SUM(amount) as total')
            ->where('pharmacy_id', $pharmacyId)
            ->when($medicineIds !== null, function (Builder $query) use ($medicineIds) {
                $query->whereIn('medicine_id', $medicineIds);
            })
            ->groupBy('medicine_id');
    }

    /**
     * Prefer a pharmacy that already has fulfillments so the first load is not empty.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\Pharmacy>  $pharmacies
     */
    private function defaultPharmacyIdForStock($pharmacies): ?int
    {
        if ($pharmacies->isEmpty()) {
            return null;
        }

        $ids = $pharmacies->pluck('id')->map(fn ($id) => (int) $id)->all();

        $withStock = (int) (PharmacyFulfillment::query()
            ->select('pharmacy_id')
            ->selectRaw('COUNT(*) as fulfillment_count')
            ->whereIn('pharmacy_id', $ids)
            ->groupBy('pharmacy_id')
            ->orderByDesc('fulfillment_count')
            ->value('pharmacy_id') ?? 0);

        if ($withStock && in_array($withStock, $ids, true)) {
            return $withStock;
        }

        return (int) $pharmacies->first()->id;
    }

    /**
     * Export pharmacy fulfillments list to Excel or PDF using current filters.
     */
    public function exportReport(Request $request)
    {
        [$dateFrom, $dateTo] = $this->resolveIndexDateFilters($request);
        // Cap export size to avoid gateway timeouts on production.
        $items = $this->buildIndexQuery($request, $dateFrom, $dateTo)->limit(2000)->get();

        if ($request->get('type') === 'pdf') {
            $html = view('pages.pharmacy_fulfillments.report_pdf', compact('items'))->render();

            $mpdf = new Mpdf(['format' => 'A4-L']);
            $mpdf->WriteHTML($html);
            $mpdf->Output('pharmacy_fulfillments_report.pdf', 'D');
            return null;
        }

        // Excel export
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Header row
        $headers = [
            localize('global.number'),
            localize('global.medicine'),
            localize('global.unit_type'),
            localize('global.amount'),
            localize('global.form_no'),
            localize('global.date'),
            localize('global.pharmacy'),
            localize('global.user'),
            localize('global.created_by'),
            localize('global.created_at'),
        ];

        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '1', $header);
            $sheet->getColumnDimension($col)->setAutoSize(true);
            $col++;
        }

        // Data rows
        $row = 2;
        foreach ($items as $index => $item) {
            $sheet->setCellValue('A' . $row, $index + 1);
            $sheet->setCellValue('B' . $row, $item->medicine->name ?? '-');
            $sheet->setCellValue('C' . $row, $item->unit_type ?? '-');
            $sheet->setCellValue('D' . $row, $item->amount);
            $sheet->setCellValue('E' . $row, $item->form_no);

            $dateStr = '';
            if ($item->date) {
                $dateStr = \Hekmatinasser\Verta\Facades\Verta::instance($item->date)->format('Y/m/d');
            }
            $sheet->setCellValue('F' . $row, $dateStr);

            $sheet->setCellValue('G' . $row, $item->pharmacy->name ?? '-');
            $sheet->setCellValue('H' . $row, $item->user->name ?? '-');
            $sheet->setCellValue('I' . $row, $item->createdBy->name ?? '-');

            $createdAtStr = '';
            if ($item->created_at) {
                $createdAtStr = \Hekmatinasser\Verta\Facades\Verta::instance($item->created_at)->format('Y/m/d H:i');
            }
            $sheet->setCellValue('J' . $row, $createdAtStr);

            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $response = new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment;filename="pharmacy_fulfillments_report.xlsx"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }
}
