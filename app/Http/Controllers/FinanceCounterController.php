<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PaginatesInertiaIndex;
use App\Models\FinanceCounter;
use App\Models\FinanceCounterLedgerEntry;
use App\Models\Invoice;
use App\Support\FinanceCounterSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FinanceCounterController extends Controller
{
    use PaginatesInertiaIndex;

    public function index(Request $request): Response
    {
        $this->authorizeFinance($request);

        $user = $request->user();
        $query = FinanceCounter::query()
            ->where('branch_id', $user->branch_id)
            ->orderBy('name');

        $paginator = $this->paginateQuery($query, $request);

        return Inertia::render('Finance/Counters/Index', [
            'counters' => $this->paginationPayload($paginator, fn (FinanceCounter $counter) => [
                'id' => $counter->id,
                'name' => $counter->name,
                'code' => $counter->code,
                'is_active' => $counter->is_active,
                'allowed_scopes' => $counter->allowed_scopes ?? [],
                'current_balance' => $counter->current_balance,
                'show_url' => route('finance.counters.show', $counter),
                'edit_url' => route('finance.counters.edit', $counter),
            ]),
            'scopeOptions' => $this->scopeOptions(),
            'permissions' => [
                'manage' => $request->user()->hasRole(['admin', 'super_admin'])
                    || $request->user()->can('Finance.Manage')
                    || $request->user()->can('FinanceCounter.Edit'),
            ],
            'urls' => [
                'index' => route('finance.counters.index'),
                'create' => route('finance.counters.create'),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorizeManage($request);

        $urls = $this->formUrls();
        $urls['back'] = $urls['index'];

        return Inertia::render('Finance/Counters/Create', [
            'scopeOptions' => $this->scopeOptions(),
            'urls' => $urls,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManage($request);

        $data = $this->validateCounter($request);
        $data['branch_id'] = $request->user()->branch_id;

        FinanceCounter::create($data);

        return redirect()
            ->route('finance.counters.index')
            ->with('success', localize('global.created_successfully'));
    }

    public function edit(Request $request, FinanceCounter $counter): Response
    {
        $this->authorizeManage($request);
        $this->ensureBranch($request, $counter);

        $urls = $this->formUrls($counter);
        $urls['back'] = $urls['index'];

        return Inertia::render('Finance/Counters/Edit', [
            'counter' => [
                'id' => $counter->id,
                'name' => $counter->name,
                'code' => $counter->code,
                'is_active' => $counter->is_active,
                'allowed_scopes' => $counter->allowed_scopes ?? [],
            ],
            'scopeOptions' => $this->scopeOptions(),
            'urls' => $urls,
        ]);
    }

    public function update(Request $request, FinanceCounter $counter): RedirectResponse
    {
        $this->authorizeManage($request);
        $this->ensureBranch($request, $counter);

        $counter->update($this->validateCounter($request));

        return redirect()
            ->route('finance.counters.index')
            ->with('success', localize('global.updated_successfully'));
    }

    public function show(Request $request, FinanceCounter $counter): Response
    {
        $this->authorizeFinance($request);
        $this->ensureBranch($request, $counter);

        $entries = FinanceCounterLedgerEntry::query()
            ->where('finance_counter_id', $counter->id)
            ->with(['payment:id,amount,method', 'invoice:id,uuid,billing_scope'])
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (FinanceCounterLedgerEntry $entry) => [
                'id' => $entry->id,
                'direction' => $entry->direction,
                'amount' => $entry->amount,
                'notes' => $entry->notes,
                'created_at' => $entry->created_at?->format('Y-m-d H:i'),
                'invoice_uuid' => $entry->invoice?->uuid,
                'billing_scope' => $entry->invoice?->billing_scope,
            ]);

        return Inertia::render('Finance/Counters/Show', [
            'counter' => [
                'id' => $counter->id,
                'name' => $counter->name,
                'code' => $counter->code,
                'current_balance' => $counter->current_balance,
                'allowed_scopes' => $counter->allowed_scopes ?? [],
            ],
            'entries' => $entries->values()->all(),
            'urls' => [
                'index' => route('finance.counters.index'),
                'edit' => route('finance.counters.edit', $counter),
            ],
        ]);
    }

    public function select(Request $request): RedirectResponse
    {
        $this->authorizeFinance($request);

        $validated = $request->validate([
            'finance_counter_id' => 'required|exists:finance_counters,id',
        ]);

        $counter = FinanceCounter::query()->findOrFail($validated['finance_counter_id']);
        $this->ensureBranch($request, $counter);
        abort_unless($counter->is_active, 422);

        FinanceCounterSession::setActive((int) $counter->id);

        return redirect()->back()->with('success', localize('global.finance_counter_selected'));
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function scopeOptions(): array
    {
        return collect(FinanceCounter::allBillingScopes())
            ->map(fn (string $scope) => [
                'value' => $scope,
                'label' => Invoice::scopeLabel($scope),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCounter(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'code' => 'required|string|max:32',
            'is_active' => 'nullable|boolean',
            'allowed_scopes' => 'required|array|min:1',
            'allowed_scopes.*' => 'string|in:'.implode(',', FinanceCounter::allBillingScopes()),
        ]);

        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        return $data;
    }

    /**
     * @return array<string, string>
     */
    private function formUrls(?FinanceCounter $counter = null): array
    {
        return [
            'index' => route('finance.counters.index'),
            'store' => route('finance.counters.store'),
            'update' => $counter ? route('finance.counters.update', $counter) : '',
            'back' => route('finance.counters.index'),
        ];
    }

    private function authorizeManage(Request $request): void
    {
        abort_unless(
            $request->user()->hasRole(['admin', 'super_admin'])
            || $request->user()->can('Finance.Manage')
            || $request->user()->can('FinanceCounter.Edit'),
            403
        );
    }

    private function authorizeFinance(Request $request): void
    {
        abort_unless(
            $request->user()->hasRole(['admin', 'super_admin'])
            || $request->user()->can('Finance.Show')
            || $request->user()->can('Finance.Manage')
            || $request->user()->can('Invoice.Pay'),
            403
        );
    }

    private function ensureBranch(Request $request, FinanceCounter $counter): void
    {
        if ($request->user()->hasRole(['admin', 'super_admin'])) {
            return;
        }

        abort_unless((int) $counter->branch_id === (int) $request->user()->branch_id, 403);
    }
}