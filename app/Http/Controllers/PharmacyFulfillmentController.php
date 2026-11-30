<?php

namespace App\Http\Controllers;

use App\Models\DepotRequest;
use App\Models\PharmacyFulfillment;
use App\Models\Medicine;
use App\Models\Pharmacy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Mpdf\Mpdf;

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
     * Pharmacy stock dashboard: income (sum of fulfillments) minus outcome (sum of outcomes) per medicine per pharmacy.
     * Always scoped to ONE pharmacy. Cards use direct aggregates; the list uses a temp table built on the same connection.
     */
    public function stock(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->hasRole(['admin', 'super_admin']);
        $userPharmacies = $user->activePharmacies()->get(['pharmacies.id', 'pharmacies.name']);

        // Always scope to ONE pharmacy on stock — scanning all pharmacies 504s on production.
        $pharmacies = $isAdmin
            ? Pharmacy::query()->orderBy('name')->get(['id', 'name'])
            : $userPharmacies->sortBy('name')->values();

        $selectedPharmacyId = $request->filled('pharmacy_id')
            ? (int) $request->pharmacy_id
            : $this->defaultPharmacyIdForStock($pharmacies);

        if ($selectedPharmacyId && !$isAdmin && !$userPharmacies->pluck('id')->contains($selectedPharmacyId)) {
            abort(403);
        }

        $stockStats = [
            'medicine_types' => 0,
            'distributed' => 0,
            'left_in_stock' => 0,
            'pending_from_depot' => 0,
        ];

        if (!$selectedPharmacyId) {
            $stockItems = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);
            $medicines = collect();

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
        $pharmacyNameSql = DB::getPdo()->quote($pharmacyName);

        // Cards: direct aggregates (do not depend on the temp table — more reliable on production).
        $stockStats = $this->pharmacyStockStats($pharmacyId);

        // Cap medicine filter options so select2 payload stays small.
        $medicines = Medicine::query()
            ->whereNull('deleted_at')
            ->whereIn('id', function ($query) use ($pharmacyId) {
                $query->select('medicine_id')
                    ->from('pharmacy_fulfillments')
                    ->where('pharmacy_id', $pharmacyId)
                    ->whereNull('deleted_at');
            })
            ->orderBy('name')
            ->limit(400)
            ->get(['id', 'name']);

        if ($request->filled('medicine_id')) {
            $selectedMedicineId = (int) $request->medicine_id;
            if (!$medicines->contains('id', $selectedMedicineId)) {
                $selectedMedicine = Medicine::query()
                    ->whereNull('deleted_at')
                    ->whereKey($selectedMedicineId)
                    ->first(['id', 'name']);
                if ($selectedMedicine) {
                    $medicines = $medicines->prepend($selectedMedicine)->values();
                }
            }
        }

        // Build stock once into a temp table for the paginated list.
        $cte = "
            WITH ft AS (
                SELECT pharmacy_id, medicine_id, SUM(CAST(amount AS UNSIGNED)) AS total
                FROM pharmacy_fulfillments
                WHERE deleted_at IS NULL AND pharmacy_id = {$pharmacyId}
                GROUP BY pharmacy_id, medicine_id
            ),
            ot AS (
                SELECT p.pharmacy_id,
                       COALESCE(pai.medicine_id, pi.medicine_id) AS medicine_id,
                       SUM(COALESCE(COALESCE(pai.amount, pi.amount), 0)) AS total
                FROM prescriptions p
                INNER JOIN prescription_items pi
                    ON pi.prescription_id = p.id
                    AND pi.deleted_at IS NULL
                LEFT JOIN prescription_alternative_items pai
                    ON pai.prescription_item_id = pi.id
                    AND pai.prescription_id = pi.prescription_id
                    AND pai.is_selected = 1
                    AND pai.deleted_at IS NULL
                WHERE p.deleted_at IS NULL
                  AND p.is_completed = 1
                  AND p.pharmacy_id = {$pharmacyId}
                GROUP BY p.pharmacy_id, COALESCE(pai.medicine_id, pi.medicine_id)
            ),
            pairs AS (
                SELECT pharmacy_id, medicine_id FROM ft
                UNION
                SELECT pharmacy_id, medicine_id FROM ot
            )
            SELECT
                m.id AS medicine_id,
                m.name AS medicine_name,
                {$pharmacyId} AS pharmacy_id,
                {$pharmacyNameSql} AS pharmacy_name,
                COALESCE(ft.total, 0) AS income,
                COALESCE(ot.total, 0) AS outcome,
                COALESCE(ft.total, 0) - COALESCE(ot.total, 0) AS stock
            FROM pairs u
            INNER JOIN medicines m ON m.id = u.medicine_id AND m.deleted_at IS NULL
            LEFT JOIN ft ON ft.pharmacy_id = u.pharmacy_id AND ft.medicine_id = u.medicine_id
            LEFT JOIN ot ON ot.pharmacy_id = u.pharmacy_id AND ot.medicine_id = u.medicine_id
        ";

        // Explicit schema + PK: works on hosts with sql_require_primary_key; keeps CTE separate from CREATE.
        DB::statement('DROP TEMPORARY TABLE IF EXISTS tmp_pf_stock');
        DB::statement('
            CREATE TEMPORARY TABLE tmp_pf_stock (
                medicine_id BIGINT UNSIGNED NOT NULL,
                medicine_name VARCHAR(255) NOT NULL,
                pharmacy_id BIGINT UNSIGNED NOT NULL,
                pharmacy_name VARCHAR(255) NOT NULL,
                income BIGINT NOT NULL DEFAULT 0,
                outcome BIGINT NOT NULL DEFAULT 0,
                stock BIGINT NOT NULL DEFAULT 0,
                PRIMARY KEY (medicine_id),
                KEY tmp_pf_stock_stock (stock)
            ) ENGINE=InnoDB
        ');
        DB::statement("INSERT INTO tmp_pf_stock {$cte}");

        $baseQuery = DB::table('tmp_pf_stock');

        if ($request->filled('search')) {
            $baseQuery->where('medicine_name', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('medicine_id')) {
            $baseQuery->where('medicine_id', (int) $request->medicine_id);
        }

        $stockStatus = $request->get('stock_status');
        if ($stockStatus === 'out_of_stock') {
            $baseQuery->where('stock', '<=', 0);
        } elseif ($stockStatus === 'low_stock') {
            $baseQuery->where('stock', '>', 0)->where('stock', '<=', 10);
        }

        $sortBy = $request->get('sort_by', 'medicine');
        $sortOrder = strtolower($request->get('sort_order', 'asc')) === 'desc' ? 'desc' : 'asc';
        $sortableColumns = [
            'medicine' => 'medicine_name',
            'pharmacy' => 'pharmacy_name',
            'income' => 'income',
            'outcome' => 'outcome',
            'stock' => 'stock',
        ];
        $sortColumn = $sortableColumns[$sortBy] ?? 'medicine_name';

        $perPage = min(50, max(10, (int) $request->get('per_page', 15)));
        // Full Laravel paginate is safe here: COUNT runs on the temp table, not the heavy CTE.
        $stockItems = $baseQuery
            ->orderBy($sortColumn, $sortOrder)
            ->orderBy('medicine_name')
            ->paginate($perPage)
            ->appends(array_merge($request->query(), ['pharmacy_id' => $selectedPharmacyId]));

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
     * Prefer a pharmacy that already has fulfillments so cards are not empty on first load.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\Pharmacy>  $pharmacies
     */
    private function defaultPharmacyIdForStock($pharmacies): ?int
    {
        if ($pharmacies->isEmpty()) {
            return null;
        }

        $ids = $pharmacies->pluck('id')->map(fn ($id) => (int) $id)->all();
        $withStock = (int) (DB::table('pharmacy_fulfillments')
            ->select('pharmacy_id', DB::raw('COUNT(*) as fulfillment_count'))
            ->whereNull('deleted_at')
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
     * Summary cards for one pharmacy — light direct queries (no temp table).
     *
     * @return array{medicine_types: int, distributed: int, left_in_stock: int, pending_from_depot: int}
     */
    private function pharmacyStockStats(int $pharmacyId): array
    {
        $incomeTotal = (int) DB::table('pharmacy_fulfillments')
            ->whereNull('deleted_at')
            ->where('pharmacy_id', $pharmacyId)
            ->sum(DB::raw('CAST(amount AS UNSIGNED)'));

        $outcomeRow = DB::selectOne("
            SELECT COALESCE(SUM(line_total), 0) AS total
            FROM (
                SELECT SUM(COALESCE(COALESCE(pai.amount, pi.amount), 0)) AS line_total
                FROM prescriptions p
                INNER JOIN prescription_items pi
                    ON pi.prescription_id = p.id
                    AND pi.deleted_at IS NULL
                LEFT JOIN prescription_alternative_items pai
                    ON pai.prescription_item_id = pi.id
                    AND pai.prescription_id = pi.prescription_id
                    AND pai.is_selected = 1
                    AND pai.deleted_at IS NULL
                WHERE p.deleted_at IS NULL
                  AND p.is_completed = 1
                  AND p.pharmacy_id = ?
                GROUP BY p.id, COALESCE(pai.medicine_id, pi.medicine_id)
            ) outcome_lines
        ", [$pharmacyId]);

        $distributed = (int) ($outcomeRow->total ?? 0);

        $medicineTypes = (int) DB::selectOne("
            SELECT COUNT(*) AS total FROM (
                SELECT medicine_id FROM pharmacy_fulfillments
                WHERE deleted_at IS NULL AND pharmacy_id = ?
                UNION
                SELECT COALESCE(pai.medicine_id, pi.medicine_id) AS medicine_id
                FROM prescriptions p
                INNER JOIN prescription_items pi
                    ON pi.prescription_id = p.id
                    AND pi.deleted_at IS NULL
                LEFT JOIN prescription_alternative_items pai
                    ON pai.prescription_item_id = pi.id
                    AND pai.prescription_id = pi.prescription_id
                    AND pai.is_selected = 1
                    AND pai.deleted_at IS NULL
                WHERE p.deleted_at IS NULL
                  AND p.is_completed = 1
                  AND p.pharmacy_id = ?
                  AND COALESCE(pai.medicine_id, pi.medicine_id) IS NOT NULL
            ) medicine_pairs
        ", [$pharmacyId, $pharmacyId])->total;

        // Include approved: still waiting on depot to fulfill the request.
        $pendingFromDepot = (int) DB::table('depot_request_items as dri')
            ->join('depot_requests as dr', 'dr.id', '=', 'dri.depot_request_id')
            ->whereNull('dr.deleted_at')
            ->where('dr.pharmacy_id', $pharmacyId)
            ->whereIn('dr.status', [
                DepotRequest::STATUS_PENDING,
                DepotRequest::STATUS_APPROVED,
            ])
            ->whereNotNull('dri.medicine_id')
            ->sum('dri.quantity');

        return [
            'medicine_types' => $medicineTypes,
            'distributed' => $distributed,
            'left_in_stock' => $incomeTotal - $distributed,
            'pending_from_depot' => $pendingFromDepot,
        ];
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
