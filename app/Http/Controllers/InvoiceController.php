<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PaginatesInertiaIndex;
use App\Models\FinanceCounter;
use App\Models\Invoice;
use App\Models\PaymentReceipt;
use App\Services\InvoiceService;
use App\Support\FinanceCounterSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class InvoiceController extends Controller
{
    use PaginatesInertiaIndex;

    private const FILTER_KEYS = ['search', 'status', 'billing_scope', 'per_page'];

    public function __construct(private readonly InvoiceService $invoices)
    {
    }

    public function index(Request $request): Response
    {
        $this->authorizeFinance($request);

        $user = $request->user();
        $activeCounter = FinanceCounterSession::activeCounter($user);

        $query = Invoice::query()
            ->with([
                'patient:id,name,last_name',
                'invoiceable',
                'receipts:id,uuid,invoice_id',
            ])
            ->where('branch_id', $user->branch_id)
            ->where('billing_scope', '!=', Invoice::SCOPE_LEGACY)
            ->latest('id');

        if ($activeCounter) {
            $scopes = $activeCounter->allowed_scopes ?? [];
            if (! empty($scopes)) {
                $query->whereIn('billing_scope', $scopes);
            }
        }

        if ($request->filled('billing_scope')) {
            $query->where('billing_scope', $request->billing_scope);
        }

        if ($request->filled('status')) {
            if ($request->status === 'unpaid') {
                $query->whereIn('status', [Invoice::STATUS_DRAFT, Invoice::STATUS_ISSUED]);
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($builder) use ($search) {
                $builder->where('uuid', 'like', "%{$search}%")
                    ->orWhereHas('patient', function ($patientQuery) use ($search) {
                        $patientQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
            });
        }

        $paginator = $this->paginateQuery($query, $request);

        return Inertia::render('Finance/Invoices/Index', [
            'invoices' => $this->paginationPayload($paginator, function (Invoice $invoice) use ($user, $activeCounter) {
                $appointment = $invoice->appointment();
                if ($appointment && ! $appointment->relationLoaded('department')) {
                    $appointment->load('department:id,name');
                }

                $canPay = $this->canPay($user)
                    && $invoice->status !== Invoice::STATUS_PAID
                    && $invoice->status !== Invoice::STATUS_CANCELLED
                    && $activeCounter
                    && $activeCounter->allowsScope((string) $invoice->billing_scope);

                $latestReceiptUuid = $invoice->status === Invoice::STATUS_PAID
                    ? $invoice->receipts->sortByDesc('id')->first()?->uuid
                    : null;

                return [
                    'id' => $invoice->id,
                    'uuid' => $invoice->uuid,
                    'patient_name' => trim(($invoice->patient?->name ?? '').' '.($invoice->patient?->last_name ?? '')),
                    'source' => class_basename((string) $invoice->invoiceable_type),
                    'department_name' => $appointment?->department?->name,
                    'billing_scope' => $invoice->billing_scope,
                    'billing_scope_label' => Invoice::scopeLabel((string) $invoice->billing_scope),
                    'status' => $invoice->status,
                    'total' => $invoice->total,
                    'paid_amount' => $invoice->paid_amount,
                    'issued_at' => $invoice->issued_at?->format('Y-m-d H:i'),
                    'paid_at' => $invoice->paid_at?->format('Y-m-d H:i'),
                    'can_pay' => $canPay,
                    'show_url' => route('finance.invoices.show', $invoice),
                    'pay_url' => route('finance.invoices.pay', $invoice),
                    'receipt_url' => $latestReceiptUuid
                        ? route('finance.receipts.print', $latestReceiptUuid)
                        : null,
                ];
            }),
            'filters' => $this->collectFilters($request, self::FILTER_KEYS),
            'stats' => [
                'draft' => Invoice::query()->where('branch_id', $user->branch_id)->where('status', Invoice::STATUS_DRAFT)->count(),
                'issued' => Invoice::query()->where('branch_id', $user->branch_id)->where('status', Invoice::STATUS_ISSUED)->count(),
                'paid' => Invoice::query()->where('branch_id', $user->branch_id)->where('status', Invoice::STATUS_PAID)->count(),
            ],
            'permissions' => [
                'pay' => $this->canPay($user),
                'issue' => $this->canPay($user),
            ],
            'financeCounter' => $this->counterPayload($user, $activeCounter),
            'scopeOptions' => collect(FinanceCounter::allBillingScopes())
                ->map(fn (string $scope) => ['value' => $scope, 'label' => Invoice::scopeLabel($scope)])
                ->values()
                ->all(),
            'urls' => [
                'index' => route('finance.invoices.index'),
                'selectCounter' => route('finance.counters.select'),
            ],
            'flash' => [
                'success' => session('success'),
                'error' => session('error'),
                'receipt_print_url' => session('receipt_print_url'),
            ],
        ]);
    }

    public function show(Request $request, Invoice $invoice): Response
    {
        $this->authorizeFinance($request);
        $this->ensureBranch($request, $invoice);

        $invoice->load([
            'patient:id,name,last_name,phone',
            'invoiceable',
            'items.labType:id,name',
            'items.billable',
            'payments.paidByUser:id,name,last_name',
            'receipts',
            'branch:id,name',
        ]);

        $appointment = $invoice->appointment();
        if ($appointment && ! $appointment->relationLoaded('department')) {
            $appointment->load('department:id,name');
        }

        $latestReceipt = $invoice->receipts->sortByDesc('id')->first();
        $activeCounter = FinanceCounterSession::activeCounter($request->user());

        return Inertia::render('Finance/Invoices/Show', [
            'invoice' => [
                'id' => $invoice->id,
                'uuid' => $invoice->uuid,
                'status' => $invoice->status,
                'billing_scope' => $invoice->billing_scope,
                'billing_scope_label' => Invoice::scopeLabel((string) $invoice->billing_scope),
                'source' => class_basename((string) $invoice->invoiceable_type),
                'subtotal' => $invoice->subtotal,
                'total' => $invoice->total,
                'paid_amount' => $invoice->paid_amount,
                'issued_at' => $invoice->issued_at?->format('Y-m-d H:i'),
                'paid_at' => $invoice->paid_at?->format('Y-m-d H:i'),
                'patient_name' => trim(($invoice->patient?->name ?? '').' '.($invoice->patient?->last_name ?? '')),
                'patient_phone' => $invoice->patient?->phone,
                'department_name' => $appointment?->department?->name,
                'branch_name' => $invoice->branch?->name,
                'items' => $invoice->items->map(fn ($item) => [
                    'id' => $item->id,
                    'item_type' => $item->item_type,
                    'description' => $item->description,
                    'unit_price' => $item->unit_price,
                    'quantity' => $item->quantity,
                    'amount' => $item->amount,
                    'payment_status' => $item->payment_status,
                ])->values()->all(),
                'payments' => $invoice->payments->map(fn ($payment) => [
                    'id' => $payment->id,
                    'amount' => $payment->amount,
                    'method' => $payment->method,
                    'paid_at' => $payment->paid_at?->format('Y-m-d H:i'),
                    'paid_by' => trim(($payment->paidByUser?->name ?? '').' '.($payment->paidByUser?->last_name ?? '')),
                ])->values()->all(),
            ],
            'receiptUrl' => $latestReceipt
                ? route('finance.receipts.print', $latestReceipt)
                : null,
            'financeCounter' => $this->counterPayload($request->user(), $activeCounter),
            'permissions' => [
                'pay' => $this->canPay($request->user())
                    && $invoice->status !== Invoice::STATUS_PAID
                    && $invoice->status !== Invoice::STATUS_CANCELLED
                    && $activeCounter
                    && $activeCounter->allowsScope((string) $invoice->billing_scope),
                'issue' => $this->canPay($request->user()) && $invoice->status === Invoice::STATUS_DRAFT,
            ],
            'urls' => [
                'index' => route('finance.invoices.index'),
                'issue' => route('finance.invoices.issue', $invoice),
                'pay' => route('finance.invoices.pay', $invoice),
                'selectCounter' => route('finance.counters.select'),
            ],
            'flash' => [
                'success' => session('success'),
                'error' => session('error'),
                'receipt_print_url' => session('receipt_print_url'),
            ],
        ]);
    }

    public function issue(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->authorizeFinance($request);
        $this->ensureBranch($request, $invoice);
        abort_unless($this->canPay($request->user()), 403);

        try {
            $this->invoices->issue($invoice);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('finance.invoices.show', $invoice)
            ->with('success', localize('global.invoice_issued_successfully'));
    }

    public function pay(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->authorizeFinance($request);
        $this->ensureBranch($request, $invoice);
        abort_unless($this->canPay($request->user()), 403);

        $data = $request->validate([
            'method' => 'nullable|in:cash,card,other',
            'notes' => 'nullable|string|max:1000',
            'amount' => 'nullable|numeric|min:0',
            'finance_counter_id' => 'nullable|integer|exists:finance_counters,id',
        ]);

        $counterId = (int) ($data['finance_counter_id'] ?? FinanceCounterSession::activeCounterId($request->user()));
        $data['finance_counter_id'] = $counterId;

        try {
            $receipt = $this->invoices->markPaid($invoice, $data);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()
            ->back()
            ->with('success', localize('global.invoice_paid_successfully'))
            ->with('receipt_print_url', route('finance.receipts.print', $receipt));
    }

    public function printReceipt(Request $request, PaymentReceipt $receipt): SymfonyResponse
    {
        $this->authorizeFinance($request);
        $receipt->load(['invoice.branch', 'payment']);

        if ((int) $receipt->invoice?->branch_id !== (int) $request->user()->branch_id
            && ! $request->user()->hasRole(['admin', 'super_admin'])) {
            abort(403);
        }

        return response()->view('pages.finance.receipt', [
            'receipt' => $receipt,
            'snapshot' => $receipt->snapshot ?? [],
        ]);
    }

    private function authorizeFinance(Request $request): void
    {
        $user = $request->user();
        abort_unless(
            $user->hasRole(['admin', 'super_admin'])
            || $user->can('Finance.Show')
            || $user->can('Finance.Manage'),
            403
        );
    }

    private function canPay($user): bool
    {
        return $user->hasRole(['admin', 'super_admin'])
            || $user->can('Finance.Manage')
            || $user->can('Invoice.Pay');
    }

    private function ensureBranch(Request $request, Invoice $invoice): void
    {
        $user = $request->user();
        if ($user->hasRole(['admin', 'super_admin'])) {
            return;
        }

        abort_unless((int) $invoice->branch_id === (int) $user->branch_id, 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function counterPayload($user, ?FinanceCounter $activeCounter): array
    {
        $counters = FinanceCounter::query()
            ->where('branch_id', $user->branch_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'current_balance', 'allowed_scopes']);

        return [
            'active' => $activeCounter ? [
                'id' => $activeCounter->id,
                'name' => $activeCounter->name,
                'code' => $activeCounter->code,
                'current_balance' => $activeCounter->current_balance,
                'allowed_scopes' => $activeCounter->allowed_scopes ?? [],
            ] : null,
            'options' => $counters->map(fn (FinanceCounter $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'code' => $c->code,
                'current_balance' => $c->current_balance,
            ])->values()->all(),
        ];
    }
}
