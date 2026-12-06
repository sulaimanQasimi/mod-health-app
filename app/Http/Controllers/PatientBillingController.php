<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\FinanceCounter;
use App\Models\Hospitalization;
use App\Models\Invoice;
use App\Support\FinanceCounterSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientBillingController extends Controller
{
    public function forAppointment(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorize('view', $appointment);

        return response()->json([
            'success' => true,
            'data' => $this->summarizeInvoices(
                Invoice::query()
                    ->where('invoiceable_type', $appointment->getMorphClass())
                    ->where('invoiceable_id', $appointment->id)
                    ->where('branch_id', $appointment->branch_id)
                    ->orderBy('billing_scope')
                    ->get(),
                $request
            ),
        ]);
    }

    public function forHospitalization(Request $request, Hospitalization $hospitalization): JsonResponse
    {
        abort_unless($hospitalization->userCanView($request->user()), 404);

        return response()->json([
            'success' => true,
            'data' => $this->summarizeInvoices(
                Invoice::query()
                    ->where('invoiceable_type', $hospitalization->getMorphClass())
                    ->where('invoiceable_id', $hospitalization->id)
                    ->where('branch_id', $hospitalization->branch_id)
                    ->orderBy('billing_scope')
                    ->get(),
                $request
            ),
        ]);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Invoice>  $invoices
     * @return array<string, mixed>
     */
    private function summarizeInvoices($invoices, Request $request): array
    {
        $counter = FinanceCounterSession::activeCounter($request->user());
        $allowed = $counter?->allowed_scopes ?? [];

        return [
            'active_counter' => $counter ? [
                'id' => $counter->id,
                'name' => $counter->name,
                'current_balance' => $counter->current_balance,
            ] : null,
            'invoices' => $invoices->map(function (Invoice $invoice) use ($allowed, $request, $counter) {
                $canPayAtCounter = $counter && in_array($invoice->billing_scope, $allowed, true)
                    && $invoice->status !== Invoice::STATUS_PAID
                    && $invoice->status !== Invoice::STATUS_CANCELLED
                    && ($request->user()->can('Invoice.Pay')
                        || $request->user()->can('Finance.Manage')
                        || $request->user()->hasRole(['admin', 'super_admin']));

                return [
                    'id' => $invoice->id,
                    'uuid' => $invoice->uuid,
                    'billing_scope' => $invoice->billing_scope,
                    'billing_scope_label' => Invoice::scopeLabel((string) $invoice->billing_scope),
                    'status' => $invoice->status,
                    'total' => $invoice->total,
                    'can_pay_at_counter' => $canPayAtCounter,
                    'show_url' => route('finance.invoices.show', $invoice),
                ];
            })->values()->all(),
        ];
    }
}