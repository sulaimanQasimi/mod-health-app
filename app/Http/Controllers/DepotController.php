<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesDepotAccess;
use App\Http\Controllers\Concerns\ProvidesDepotFormData;
use App\Models\Depot;
use App\Models\DepotRequest;
use App\Models\DepotTransaction;
use App\Models\User;
use App\Services\DepotStockService;
use App\Support\DepotRolePermissions;
use App\Support\DepotUi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepotController extends Controller
{
    use ManagesDepotAccess;
    use ProvidesDepotFormData;

    public function __construct(
        private readonly DepotStockService $stockService,
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorizeDepotPermission('depot.view');

        $query = Depot::query()->with([
            'department',
            'branch',
            'parentDepot',
            'activeUsers',
        ]);

        $this->scopeQueryToUserDepots($query, $request->user());
        $is_admin=Auth::user()->hasRole('super_admin');


    if(!$is_admin){
        $query->whereHas('activeUsers', function($query){
            $query->where('user_id', Auth::id());
        });
    }
        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        if ($request->filled('parent_depot_id')) {
            $query->where('parent_depot_id', $request->parent_depot_id);
        }
        if ($request->filled('is_active') && in_array((string) $request->is_active, ['0', '1'], true)) {
            $query->where('is_active', $request->is_active === '1');
        }
        if ($request->filled('is_base') && in_array((string) $request->is_base, ['0', '1'], true)) {
            $query->where('is_base', $request->is_base === '1');
        }

        $perPage = (int) $request->get('per_page', 15);
        if (! in_array($perPage, [10, 15, 25, 50], true)) {
            $perPage = 15;
        }

        $depots = $query->orderBy('name')->paginate($perPage)->appends($request->query());
        $options = $this->depotFormOptions();

        return view('pages.depots.index', [
            'depots' => $depots,
            'branches' => collect($options['branches'])->map(fn ($item) => (object) $item),
            'departments' => collect($options['departments'])->map(fn ($item) => (object) $item),
            'parentDepots' => collect($options['depots'])->map(fn ($item) => (object) $item),
            'permissions' => $this->depotCrudPermissions(),
            'navUrls' => $this->depotNavUrls(),
            'navPermissions' => $this->depotNavPermissions(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeDepotPermission('depot.create');

        $depotType = $this->resolveDepotType($request->query('type', old('depot_type', 'main')));
        $options = $this->depotFormOptions();

        return view('pages.depots.create', [
            'depotType' => $depotType,
            'branches' => collect($options['branches'])->map(fn ($item) => (object) $item),
            'departments' => collect($options['departments'])->map(fn ($item) => (object) $item),
            'depots' => $this->parentDepotChoices($depotType),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'last_name', 'email']),
            'navUrls' => $this->depotNavUrls(),
            'navPermissions' => $this->depotNavPermissions(),
        ]);
    }

    public function store(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $this->authorizeDepotPermission('depot.create');

        $data = $this->validateDepotForm($request);
        $isMain = ($data['depot_type'] ?? 'main') === 'main';

        $depot = DB::transaction(function () use ($data, $request, $isMain) {
            $depot = Depot::create([
                ...collect($data)->except(['user_ids', 'roles', 'depot_type', 'is_base', 'parent_depot_id', 'department_id'])->all(),
                'department_id' => $isMain ? null : ($data['department_id'] ?? null),
                'parent_depot_id' => $isMain ? null : ($data['parent_depot_id'] ?? null),
                'is_active' => $request->boolean('is_active', true),
                'is_base' => $isMain,
                'created_by' => Auth::id(),
            ]);

            $depot->syncUsers($data['user_ids'] ?? [], $data['roles'] ?? []);

            return $depot;
        });

        $message = localize('global.depot.depot_created_successfully');
        session()->flash('success', $message);

        if ($request->ajax()) {
            return response()->json([
                'message' => $message,
                'redirect' => route('depots.show', $depot),
            ]);
        }

        return redirect()
            ->route('depots.show', $depot)
            ->with('success', $message);
    }

    public function show(Depot $depot): View
    {
        $this->authorizeDepotRecord($depot, DepotRolePermissions::ACTION_VIEW);

        $depot->load([
            'department',
            'branch',
            'parentDepot',
            'activeUsers',
        ]);

        $stockItems = $this->stockService->stockItemsForDepot($depot->id)->take(10)->values();

        $recentTransactions = DepotTransaction::query()
            ->with(['medicine', 'tool', 'fromDepot', 'toDepot', 'pharmacy'])
            ->forDepot($depot->id)
            ->latest('transaction_date')
            ->latest('id')
            ->limit(10)
            ->get();

        $pendingOutgoingRequests = DepotRequest::query()
            ->with(['items.medicine', 'items.tool', 'sourceDepot', 'pharmacy'])
            ->where('requesting_depot_id', $depot->id)
            ->whereIn('status', [
                DepotRequest::STATUS_DRAFT,
                DepotRequest::STATUS_PENDING,
                DepotRequest::STATUS_APPROVED,
            ])
            ->latest('id')
            ->limit(5)
            ->get();

        $pendingIncomingRequests = DepotRequest::query()
            ->with(['items.medicine', 'items.tool', 'requestingDepot', 'pharmacy'])
            ->where('source_depot_id', $depot->id)
            ->whereIn('status', [DepotRequest::STATUS_PENDING, DepotRequest::STATUS_APPROVED])
            ->latest('id')
            ->limit(5)
            ->get();

        $allStock = $this->stockService->stockItemsForDepot($depot->id);

        return view('pages.depots.show', [
            'depot' => $depot,
            'stockItems' => $stockItems,
            'recentTransactions' => $recentTransactions,
            'transactionRows' => $recentTransactions
                ->map(fn (DepotTransaction $txn) => $this->transactionRow($txn, $depot))
                ->all(),
            'pendingOutgoingRequests' => $pendingOutgoingRequests,
            'pendingIncomingRequests' => $pendingIncomingRequests,
            'metrics' => [
                'stock_items' => $allStock->count(),
                'total_quantity' => (int) $allStock->sum('available'),
                'recent_transactions' => $recentTransactions->count(),
                'pending_requests' => $pendingOutgoingRequests->count() + $pendingIncomingRequests->count(),
            ],
            'permissions' => array_merge($this->depotCrudPermissions(), [
                'transaction_create' => $this->userCanDepotAction(
                    DepotRolePermissions::ACTION_TRANSACTION_CREATE,
                    $depot->id,
                ),
                'request_create' => $this->userCanDepotAction(
                    DepotRolePermissions::ACTION_REQUEST_CREATE,
                    $depot->id,
                ),
                'movement_pharmacy' => $this->userCanDepotAction(
                    DepotRolePermissions::ACTION_MOVEMENT_DEPOT_TO_PHARMACY,
                    $depot->id,
                ),
            ]),
            'navUrls' => $this->depotNavUrls(),
            'navPermissions' => $this->depotNavPermissions(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function transactionRow(DepotTransaction $txn, Depot $depot): array
    {
        $isDepotTransfer = $txn->type === DepotTransaction::TYPE_DEPOT_TO_DEPOT;
        $isIncomingTransfer = $isDepotTransfer && (int) $txn->to_depot_id === (int) $depot->id;
        $isOutgoingTransfer = $isDepotTransfer && (int) $txn->from_depot_id === (int) $depot->id;

        $direction = match (true) {
            in_array($txn->type, [DepotTransaction::TYPE_STOCK_IN, DepotTransaction::TYPE_ADJUSTMENT], true), $isIncomingTransfer => 'in',
            in_array($txn->type, [DepotTransaction::TYPE_STOCK_OUT, DepotTransaction::TYPE_DEPOT_TO_PHARMACY], true), $isOutgoingTransfer => 'out',
            default => 'transfer',
        };

        return [
            'type' => $txn->type,
            'type_label' => str_replace('_', ' ', $txn->type),
            'icon' => match ($direction) {
                'in' => 'bx-down-arrow-alt',
                'out' => 'bx-up-arrow-alt',
                default => 'bx-transfer-alt',
            },
            'icon_class' => $txn->type === DepotTransaction::TYPE_ADJUSTMENT
                ? 'is-adjustment'
                : 'is-'.$direction,
            'item_name' => $txn->medicine?->name ?? $txn->tool?->name ?? '-',
            'quantity' => $txn->quantity,
            'date' => $txn->transaction_date ? verta($txn->transaction_date)->format('Y-m-d') : '-',
        ];
    }

    /**
     * @param  array<string, int>  $stockStats
     * @return list<array<string, mixed>>
     */
    protected function stockStatusChips(Request $request, Depot $depot, array $stockStats, string $activeStatus): array
    {
        $chips = [
            ['value' => '', 'label' => localize('global.all'), 'icon' => 'bx-grid-alt', 'count' => $stockStats['total_items']],
            ['value' => 'healthy', 'label' => localize('global.in_stock'), 'icon' => 'bx-check-circle', 'count' => $stockStats['total_healthy']],
            ['value' => 'low_stock', 'label' => localize('global.low_stock'), 'icon' => 'bx-error', 'count' => $stockStats['total_low_stock']],
            ['value' => 'out_of_stock', 'label' => localize('global.out_of_stock'), 'icon' => 'bx-x-circle', 'count' => $stockStats['total_out_of_stock']],
        ];

        return array_map(function (array $chip) use ($request, $depot, $activeStatus) {
            $query = array_filter(
                array_merge($request->except('page'), ['stock_status' => $chip['value']]),
                fn ($value) => $value !== null && $value !== ''
            );

            $chip['url'] = route('depots.stock', array_merge(['depot' => $depot->id], $query));
            $chip['active'] = $activeStatus === (string) $chip['value'];

            return $chip;
        }, $chips);
    }

    /**
     * Dedicated "Depot Stock" page for the current user's depot(s).
     */
    public function myStock(Request $request): View|RedirectResponse
    {
        $this->authorizeDepotPermission('depot.view');

        $user = $request->user();
        $userDepots = $user->activeDepots()->orderBy('depots.name')->get(['depots.id', 'depots.name', 'depots.is_active', 'depots.is_base']);

        if ($userDepots->isEmpty()) {
            $query = Depot::query()->where('is_active', true)->orderBy('name');
            $this->scopeQueryToUserDepots($query, $user);
            $userDepots = $query->get(['id', 'name', 'is_active', 'is_base']);
        }

        if ($userDepots->isEmpty()) {
            return redirect()->route('depots.index')
                ->with('warning', localize('global.depot.no_depot_assigned'));
        }

        $selectedDepotId = $request->filled('depot_id')
            ? (int) $request->depot_id
            : (int) $userDepots->first()->id;

        if (! $userDepots->pluck('id')->contains($selectedDepotId)) {
            abort(403);
        }

        $depot = $userDepots->firstWhere('id', $selectedDepotId)
            ?? Depot::query()->findOrFail($selectedDepotId);

        $this->authorizeDepotRecord($depot, DepotRolePermissions::ACTION_VIEW);

        $itemType = $request->get('item_type') ?: null;
        $search = $request->get('search') ?: null;
        $stockStatus = $request->get('stock_status') ?: null;
        $sortBy = $request->get('sort_by', 'name');
        $sortOrder = $request->get('sort_order', 'asc');

        $stockStats = $this->stockService->stockStatsForDepot($depot->id);

        $stockItems = $this->stockService
            ->stockItemsForDepot($depot->id, $itemType, $search, includeZero: true)
            ->when(
                ! $stockStatus,
                fn ($items) => $items->where('available', '>', 0),
            )
            ->pipe(fn ($items) => $this->stockService->filterAndSortStockItems(
                $items,
                $stockStatus,
                (string) $sortBy,
                (string) $sortOrder,
            ))
            ->map(fn (array $item) => [
                ...$item,
                'stock_status' => DepotUi::stockLevel((int) $item['available']),
                'is_tool' => $item['item_type'] === 'tool',
                'item_type_label' => $item['item_type'] === 'tool'
                    ? localize('global.depot.tool')
                    : localize('global.medicine'),
            ])
            ->values();

        $maxQuantity = max(1, (int) ($stockItems->max('available') ?: 1));
        $stockItems = $stockItems->map(function (array $item) use ($maxQuantity) {
            $available = (int) $item['available'];

            return [
                ...$item,
                'bar_percent' => min(100, max(0, (int) round(($available / $maxQuantity) * 100))),
            ];
        });

        $perPage = min(50, max(10, (int) $request->get('per_page', 25)));
        $page = max(1, (int) $request->get('page', 1));
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $stockItems->forPage($page, $perPage)->values(),
            $stockItems->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $activeStatus = (string) ($stockStatus ?? '');
        $statusChips = [
            [
                'value' => '',
                'label' => localize('global.all'),
                'icon' => 'bx-grid-alt',
                'count' => $stockStats['total_healthy'] + $stockStats['total_low_stock'],
                'active' => $activeStatus === '',
            ],
            [
                'value' => 'healthy',
                'label' => localize('global.in_stock'),
                'icon' => 'bx-check-circle',
                'count' => $stockStats['total_healthy'],
                'active' => $activeStatus === 'healthy',
            ],
            [
                'value' => 'low_stock',
                'label' => localize('global.low_stock'),
                'icon' => 'bx-error',
                'count' => $stockStats['total_low_stock'],
                'active' => $activeStatus === 'low_stock',
            ],
            [
                'value' => 'out_of_stock',
                'label' => localize('global.out_of_stock'),
                'icon' => 'bx-x-circle',
                'count' => $stockStats['total_out_of_stock'],
                'active' => $activeStatus === 'out_of_stock',
            ],
        ];

        foreach ($statusChips as &$chip) {
            $query = array_filter(
                array_merge($request->except(['page', 'stock_status']), [
                    'depot_id' => $selectedDepotId,
                    'stock_status' => $chip['value'],
                ]),
                fn ($value) => $value !== null && $value !== ''
            );
            $chip['url'] = route('depots.my_stock', $query);
        }
        unset($chip);

        return view('pages.depots.my_stock', [
            'depot' => $depot,
            'userDepots' => $userDepots,
            'selectedDepotId' => $selectedDepotId,
            'stockItems' => $paginator,
            'stockStats' => $stockStats,
            'maxQuantity' => $maxQuantity,
            'itemType' => $itemType,
            'search' => $search,
            'filters' => [
                'item_type' => (string) ($itemType ?? ''),
                'search' => (string) ($search ?? ''),
                'stock_status' => $activeStatus,
                'sort_by' => (string) $sortBy,
                'sort_order' => (string) $sortOrder,
                'per_page' => $perPage,
            ],
            'statusChips' => $statusChips,
            'permissions' => [
                'request_create' => $this->userCanDepotAction(
                    DepotRolePermissions::ACTION_REQUEST_CREATE,
                    $depot->id,
                ),
                'transaction_create' => $this->userCanDepotAction(
                    DepotRolePermissions::ACTION_TRANSACTION_CREATE,
                    $depot->id,
                ),
            ],
        ]);
    }

    public function stock(Request $request, Depot $depot): View
    {
        $this->authorizeDepotRecord($depot, DepotRolePermissions::ACTION_VIEW);

        $itemType = $request->get('item_type') ?: null;
        $search = $request->get('search') ?: null;
        $stockStatus = $request->get('stock_status') ?: null;
        $sortBy = $request->get('sort_by', 'name');
        $sortOrder = $request->get('sort_order', 'asc');

        $stockItems = $this->stockService
            ->stockItemsForDepot($depot->id, $itemType, $search, includeZero: true)
            ->when(
                ! $stockStatus,
                fn ($items) => $items->where('available', '>', 0),
            )
            ->pipe(fn ($items) => $this->stockService->filterAndSortStockItems(
                $items,
                $stockStatus,
                (string) $sortBy,
                (string) $sortOrder,
            ))
            ->map(fn (array $item) => [
                ...$item,
                'stock_status' => DepotUi::stockLevel((int) $item['available']),
            ])
            ->values();

        $maxQuantity = max(1, (int) ($stockItems->max('available') ?: 1));

        $stockItems = $stockItems->map(function (array $item) use ($maxQuantity) {
            $isTool = $item['item_type'] === 'tool';

            return [
                ...$item,
                'is_tool' => $isTool,
                'item_type_label' => $isTool ? localize('global.depot.tool') : localize('global.medicine'),
                'bar_percent' => min(100, max(0, (int) round(((int) $item['available'] / $maxQuantity) * 100))),
            ];
        });

        $stockStats = $this->stockService->stockStatsForDepot($depot->id);

        $filters = [
            'item_type' => (string) ($itemType ?? ''),
            'search' => (string) ($search ?? ''),
            'stock_status' => (string) ($stockStatus ?? ''),
            'sort_by' => (string) $sortBy,
            'sort_order' => (string) $sortOrder,
        ];

        return view('pages.depots.stock', [
            'depot' => $depot,
            'stockItems' => $stockItems,
            'stockStats' => $stockStats,
            'stockCount' => $stockStats['total_items'],
            'stockTotal' => $stockStats['total_quantity'],
            'medicineCount' => $stockStats['medicine_count'],
            'toolCount' => $stockStats['tool_count'],
            'maxQuantity' => $maxQuantity,
            'itemType' => $itemType,
            'search' => $search,
            'filters' => $filters,
            'activeStatus' => $filters['stock_status'],
            'statusChips' => $this->stockStatusChips($request, $depot, $stockStats, $filters['stock_status']),
            'permissions' => [
                'request_create' => $this->userCanDepotAction(
                    DepotRolePermissions::ACTION_REQUEST_CREATE,
                    $depot->id,
                ),
                'transaction_create' => $this->userCanDepotAction(
                    DepotRolePermissions::ACTION_TRANSACTION_CREATE,
                    $depot->id,
                ),
            ],
            'navUrls' => $this->depotNavUrls(),
            'navPermissions' => $this->depotNavPermissions(),
        ]);
    }

    public function edit(Depot $depot): View
    {
        $this->authorizeDepotPermission('depot.update');

        $depot->load('activeUsers');
        $depotType = $depot->is_base ? 'main' : 'section';
        $options = $this->depotFormOptions($depot);

        return view('pages.depots.edit', [
            'depot' => $depot,
            'depotType' => $depotType,
            'branches' => collect($options['branches'])->map(fn ($item) => (object) $item),
            'departments' => collect($options['departments'])->map(fn ($item) => (object) $item),
            'depots' => $this->parentDepotChoices($depotType, $depot->id),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'last_name', 'email']),
            'navUrls' => $this->depotNavUrls(),
            'navPermissions' => $this->depotNavPermissions(),
        ]);
    }

    public function update(Request $request, Depot $depot): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $this->authorizeDepotPermission('depot.update');

        $lockedType = $depot->is_base ? 'main' : 'section';
        $request->merge(['depot_type' => $lockedType]);
        $data = $this->validateDepotForm($request, $depot);
        $isMain = $lockedType === 'main';

        DB::transaction(function () use ($data, $request, $depot, $isMain) {
            $depot->update([
                ...collect($data)->except(['user_ids', 'roles', 'depot_type', 'is_base', 'parent_depot_id', 'department_id'])->all(),
                'department_id' => $isMain ? null : ($data['department_id'] ?? null),
                'parent_depot_id' => $isMain ? null : ($data['parent_depot_id'] ?? null),
                'is_active' => $request->boolean('is_active'),
                'is_base' => $isMain,
                'updated_by' => Auth::id(),
            ]);

            $depot->syncUsers($data['user_ids'] ?? [], $data['roles'] ?? []);
        });

        $message = localize('global.depot.depot_updated_successfully');
        session()->flash('success', $message);

        if ($request->ajax()) {
            return response()->json([
                'message' => $message,
                'redirect' => route('depots.show', $depot),
            ]);
        }

        return redirect()
            ->route('depots.show', $depot)
            ->with('success', $message);
    }

    public function destroy(Depot $depot): RedirectResponse
    {
        $this->authorizeDepotPermission('depot.delete');

        $depot->delete();

        return redirect()
            ->route('depots.index')
            ->with('success', localize('global.depot.depot_deleted_successfully'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateDepotForm(Request $request, ?Depot $depot = null): array
    {
        $depotType = $this->resolveDepotType($request->input('depot_type', 'main'));
        $parentRule = $depotType === 'section'
            ? [
                'required',
                Rule::exists('depots', 'id')->where(fn ($q) => $q->where('is_base', true)->where('is_active', true)),
            ]
            : ['nullable'];

        if ($depot && $depotType === 'section') {
            $parentRule[] = 'not_in:'.$depot->id;
        }

        return $request->validate([
            'depot_type' => 'required|in:main,section',
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'is_base' => 'nullable|boolean',
            'department_id' => 'nullable|exists:departments,id',
            'branch_id' => 'nullable|exists:branches,id',
            'parent_depot_id' => $parentRule,
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'nullable|exists:users,id',
            'roles' => 'nullable|array',
            'roles.*' => 'nullable|in:manager,staff,procurement,viewer',
        ]);
    }

    private function resolveDepotType(?string $type): string
    {
        return in_array($type, ['main', 'section'], true) ? $type : 'main';
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function parentDepotChoices(string $depotType, ?int $excludeDepotId = null)
    {
        if ($depotType !== 'section') {
            return collect();
        }

        $query = Depot::query()
            ->where('is_active', true)
            ->where('is_base', true)
            ->orderBy('name');

        if ($excludeDepotId) {
            $query->whereKeyNot($excludeDepotId);
        }

        return $query->get(['id', 'name']);
    }
}
