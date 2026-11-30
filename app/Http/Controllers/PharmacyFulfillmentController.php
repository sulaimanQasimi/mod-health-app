<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyFulfillment;
use App\Models\PrescriptionItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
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
     * Pharmacy stock list with a low-load strategy:
     * - Default/search: paginate from fulfillments only, then compute outcome for that page's medicines.
     * - Stock-status filters: short-lived cache of full pharmacy rows, then filter/paginate in memory.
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

        if (! $selectedPharmacyId) {
            $stockItems = new LengthAwarePaginator([], 0, 15);

            return view('pages.pharmacy_fulfillments.stock', compact(
                'stockItems',
                'pharmacies',
                'userPharmacies',
                'selectedPharmacyId'
            ));
        }

        $pharmacyId = (int) $selectedPharmacyId;
        $pharmacyName = (string) ($pharmacies->firstWhere('id', $pharmacyId)->name
            ?? Pharmacy::query()->whereKey($pharmacyId)->value('name')
            ?? '');

        $perPage = min(50, max(10, (int) $request->get('per_page', 15)));
        $page = max(1, (int) $request->get('page', 1));
        $search = trim((string) $request->get('search', ''));
        $stockStatus = (string) $request->get('stock_status', '');

        $stockItems = in_array($stockStatus, ['out_of_stock', 'low_stock'], true)
            ? $this->paginateCachedPharmacyStock($request, $pharmacyId, $pharmacyName, $search, $stockStatus, $perPage, $page)
            : $this->paginateLightPharmacyStock($request, $pharmacyId, $pharmacyName, $search, $perPage, $page);

        return view('pages.pharmacy_fulfillments.stock', compact(
            'stockItems',
            'pharmacies',
            'userPharmacies',
            'selectedPharmacyId'
        ));
    }

    /**
     * Fast path: one light income page + outcome only for those medicine IDs.
     */
    private function paginateLightPharmacyStock(
        Request $request,
        int $pharmacyId,
        string $pharmacyName,
        string $search,
        int $perPage,
        int $page,
    ): LengthAwarePaginator {
        $incomeBase = PharmacyFulfillment::query()
            ->join('medicines', 'medicines.id', '=', 'pharmacy_fulfillments.medicine_id')
            ->whereNull('medicines.deleted_at')
            ->where('pharmacy_fulfillments.pharmacy_id', $pharmacyId)
            ->when($search !== '', function (Builder $query) use ($search) {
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
     * Status filters need full stock values — cache the pharmacy snapshot briefly.
     */
    private function paginateCachedPharmacyStock(
        Request $request,
        int $pharmacyId,
        string $pharmacyName,
        string $search,
        string $stockStatus,
        int $perPage,
        int $page,
    ): LengthAwarePaginator {
        /** @var list<array{medicine_id:int,medicine_name:string,pharmacy_name:string,stock:float}> $rows */
        $rows = Cache::remember(
            "pharmacy_stock_snapshot:{$pharmacyId}",
            now()->addSeconds(90),
            fn () => $this->buildPharmacyStockSnapshot($pharmacyId, $pharmacyName)
        );

        $collection = collect($rows);

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $collection = $collection->filter(
                fn (array $row) => str_contains(mb_strtolower($row['medicine_name']), $needle)
            );
        }

        if ($stockStatus === 'out_of_stock') {
            $collection = $collection->filter(fn (array $row) => $row['stock'] <= 0);
        } elseif ($stockStatus === 'low_stock') {
            $collection = $collection->filter(fn (array $row) => $row['stock'] > 0 && $row['stock'] <= 10);
        }

        $collection = $collection->sortBy('medicine_name', SORT_NATURAL | SORT_FLAG_CASE)->values();
        $total = $collection->count();
        $items = $collection
            ->forPage($page, $perPage)
            ->map(fn (array $row) => (object) $row)
            ->values();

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
     * @return list<array{medicine_id:int,medicine_name:string,pharmacy_name:string,stock:float}>
     */
    private function buildPharmacyStockSnapshot(int $pharmacyId, string $pharmacyName): array
    {
        $income = $this->pharmacyIncomeByMedicineQuery($pharmacyId)->pluck('total', 'medicine_id');
        if ($income->isEmpty()) {
            return [];
        }

        $medicineIds = $income->keys()->map(fn ($id) => (int) $id)->all();
        $outcomes = $this->pharmacyOutcomeTotals($pharmacyId, $medicineIds);
        $names = Medicine::query()->whereIn('id', $medicineIds)->pluck('name', 'id');

        $rows = [];
        foreach ($income as $medicineId => $incomeTotal) {
            $medicineId = (int) $medicineId;
            $rows[] = [
                'medicine_id' => $medicineId,
                'medicine_name' => (string) ($names[$medicineId] ?? ''),
                'pharmacy_name' => $pharmacyName,
                'stock' => (float) $incomeTotal - (float) ($outcomes[$medicineId] ?? 0),
            ];
        }

        return $rows;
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
     * Outcome totals keyed by medicine_id, optionally limited to a page of medicines.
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
     * Outcome per medicine for one pharmacy (completed prescriptions, incl. selected alternatives).
     *
     * @param  list<int>|null  $medicineIds
     */
    private function pharmacyOutcomeByMedicineQuery(int $pharmacyId, ?array $medicineIds = null): Builder
    {
        $query = PrescriptionItem::query()
            ->selectRaw('COALESCE(pai.medicine_id, prescription_items.medicine_id) as medicine_id')
            ->selectRaw('SUM(CAST(COALESCE(pai.amount, prescription_items.amount) AS DECIMAL(18,2))) as total')
            ->join('prescriptions', function ($join) use ($pharmacyId) {
                $join->on('prescriptions.id', '=', 'prescription_items.prescription_id')
                    ->whereNull('prescriptions.deleted_at')
                    ->where('prescriptions.is_completed', 1)
                    ->where('prescriptions.pharmacy_id', $pharmacyId);
            })
            ->leftJoin('prescription_alternative_items as pai', function ($join) {
                $join->on('pai.prescription_item_id', '=', 'prescription_items.id')
                    ->on('pai.prescription_id', '=', 'prescription_items.prescription_id')
                    ->where('pai.is_selected', 1)
                    ->whereNull('pai.deleted_at');
            })
            ->groupBy(DB::raw('COALESCE(pai.medicine_id, prescription_items.medicine_id)'));

        if ($medicineIds !== null) {
            $query->where(function (Builder $inner) use ($medicineIds) {
                $inner->whereIn('prescription_items.medicine_id', $medicineIds)
                    ->orWhereIn('pai.medicine_id', $medicineIds);
            });
        }

        return $query;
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
