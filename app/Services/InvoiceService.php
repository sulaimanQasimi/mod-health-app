<?php

namespace App\Services;

use App\Models\Anesthesia;
use App\Models\Appointment;
use App\Models\BloodBank;
use App\Models\BloodComponentPrice;
use App\Models\FinanceCounter;
use App\Models\Hospitalization;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LabType;
use App\Models\PatientTestRegistration;
use App\Models\Payment;
use App\Models\PaymentReceipt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InvoiceService
{
    public function __construct(private readonly FinanceCounterLedgerService $ledger)
    {
    }

    /**
     * @param  array{patient_id:int, branch_id:int}  $context
     */
    public function openInvoiceFor(Model $invoiceable, string $billingScope, array $context): Invoice
    {
        $invoice = Invoice::query()
            ->where('invoiceable_type', $invoiceable->getMorphClass())
            ->where('invoiceable_id', $invoiceable->getKey())
            ->where('billing_scope', $billingScope)
            ->whereIn('status', [Invoice::STATUS_DRAFT, Invoice::STATUS_ISSUED])
            ->latest('id')
            ->first();

        if ($invoice) {
            return $invoice;
        }

        return Invoice::create([
            'patient_id' => $context['patient_id'],
            'invoiceable_type' => $invoiceable->getMorphClass(),
            'invoiceable_id' => $invoiceable->getKey(),
            'branch_id' => $context['branch_id'],
            'billing_scope' => $billingScope,
            'status' => Invoice::STATUS_DRAFT,
            'subtotal' => 0,
            'total' => 0,
            'paid_amount' => 0,
        ]);
    }

    public function openInvoiceForAppointment(Appointment $appointment, string $billingScope): Invoice
    {
        return $this->openInvoiceFor($appointment, $billingScope, [
            'patient_id' => (int) $appointment->patient_id,
            'branch_id' => (int) $appointment->branch_id,
        ]);
    }

    public function syncAppointmentFee(Appointment $appointment): Invoice
    {
        return DB::transaction(function () use ($appointment) {
            $invoice = $this->openInvoiceForAppointment($appointment, Invoice::SCOPE_APPOINTMENT_FEE);
            $price = max(0, (float) ($appointment->price ?? 0));

            $item = $invoice->items()
                ->where('item_type', InvoiceItem::TYPE_APPOINTMENT_FEE)
                ->where('billable_type', $appointment->getMorphClass())
                ->where('billable_id', $appointment->getKey())
                ->first();

            if (! $appointment->relationLoaded('department')) {
                $appointment->load('department:id,name');
            }
            $departmentName = $appointment->department?->name ?? '#'.$appointment->id;
            $description = localize('global.appointment_fee').' — '.$departmentName;

            if ($price <= 0) {
                if ($item && $item->payment_status === InvoiceItem::PAYMENT_UNPAID) {
                    $item->delete();
                    $invoice->recalculateTotals();
                }

                return $invoice->fresh(['items']);
            }

            if ($item && $item->payment_status === InvoiceItem::PAYMENT_PAID) {
                return $invoice;
            }

            $payload = [
                'item_type' => InvoiceItem::TYPE_APPOINTMENT_FEE,
                'description' => $description,
                'unit_price' => $price,
                'quantity' => 1,
                'amount' => $price,
                'billable_type' => $appointment->getMorphClass(),
                'billable_id' => $appointment->getKey(),
                'payment_status' => InvoiceItem::PAYMENT_UNPAID,
            ];

            if ($item) {
                $item->update($payload);
            } else {
                $invoice->items()->create($payload);
            }

            $invoice->recalculateTotals();

            return $invoice->fresh(['items']);
        });
    }

    public function addLabTestCharge(PatientTestRegistration $registration, ?LabType $labType = null): Invoice
    {
        return DB::transaction(function () use ($registration, $labType) {
            if ($labType === null) {
                $registration->loadMissing('labType');
                $labType = $registration->labType;
            }

            [$invoiceable, $scope] = $this->resolveRegistrationBilling($registration);
            $patientId = (int) ($invoiceable->getAttribute('patient_id') ?? $registration->patient_id ?? 0);
            $branchId = (int) ($invoiceable->getAttribute('branch_id') ?? $registration->branch_id ?? 0);

            if ($patientId <= 0 || $branchId <= 0) {
                throw new InvalidArgumentException('Lab registration parent is missing patient or branch.');
            }

            $invoice = $this->openInvoiceFor($invoiceable, $scope, [
                'patient_id' => $patientId,
                'branch_id' => $branchId,
            ]);

            $price = max(0, (float) ($labType?->price ?? 0));

            $exists = $invoice->items()
                ->where('billable_type', $registration->getMorphClass())
                ->where('billable_id', $registration->getKey())
                ->exists();

            if (! $exists) {
                $invoice->items()->create([
                    'item_type' => InvoiceItem::TYPE_LAB_TEST,
                    'description' => localize('global.lab_test').' — '.($labType?->name ?? '#'.$registration->id),
                    'unit_price' => $price,
                    'quantity' => 1,
                    'amount' => $price,
                    'billable_type' => $registration->getMorphClass(),
                    'billable_id' => $registration->getKey(),
                    'lab_type_id' => $labType?->id,
                    'payment_status' => InvoiceItem::PAYMENT_UNPAID,
                ]);
                $invoice->recalculateTotals();
            }

            $registration->forceFill([
                'payment_status' => InvoiceItem::PAYMENT_UNPAID,
            ])->save();

            return $invoice->fresh(['items']);
        });
    }

    public function syncBloodRequestCharge(BloodBank $bloodBank): ?Invoice
    {
        return DB::transaction(function () use ($bloodBank) {
            [$invoiceable, $scope, $itemType] = $this->resolveBloodBilling($bloodBank);

            $branchId = (int) ($bloodBank->branch_id ?? $invoiceable->getAttribute('branch_id'));
            $patientId = (int) ($bloodBank->patient_id ?? $invoiceable->getAttribute('patient_id'));

            $unitPrice = BloodComponentPrice::unitPriceFor($branchId, $bloodBank->type);
            $units = max(1, $bloodBank->orderedUnitsForWorkflow());
            $amount = round($unitPrice * max(1, $units), 2);

            if ($amount <= 0) {
                return null;
            }

            $invoice = $this->openInvoiceFor($invoiceable, $scope, [
                'patient_id' => $patientId,
                'branch_id' => $branchId,
            ]);

            $description = localize('global.blood_request')
                .' — '.($bloodBank->type ?? '')
                .' ('.$units.' '.localize('global.units').')';

            $item = $invoice->items()
                ->where('billable_type', $bloodBank->getMorphClass())
                ->where('billable_id', $bloodBank->getKey())
                ->first();

            if ($item && $item->payment_status === InvoiceItem::PAYMENT_PAID) {
                return $invoice;
            }

            $payload = [
                'item_type' => $itemType,
                'description' => $description,
                'unit_price' => $unitPrice,
                'quantity' => $units,
                'amount' => $amount,
                'billable_type' => $bloodBank->getMorphClass(),
                'billable_id' => $bloodBank->getKey(),
                'payment_status' => InvoiceItem::PAYMENT_UNPAID,
            ];

            if ($item) {
                $item->update($payload);
            } else {
                $invoice->items()->create($payload);
            }

            $invoice->recalculateTotals();

            $bloodBank->forceFill(['payment_status' => InvoiceItem::PAYMENT_UNPAID])->save();

            return $invoice->fresh(['items']);
        });
    }

    public function syncOperationCharge(Anesthesia $anesthesia): ?Invoice
    {
        if (! $anesthesia->operation_type_id) {
            return null;
        }

        return DB::transaction(function () use ($anesthesia) {
            $anesthesia->loadMissing('operationType:id,name,price');
            $operationType = $anesthesia->operationType;
            $price = max(0, (float) ($operationType?->price ?? 0));

            if ($price <= 0) {
                return null;
            }

            [$invoiceable, $scope, $itemType] = $this->resolveOperationBilling($anesthesia);
            $patientId = (int) ($anesthesia->patient_id ?? $invoiceable->getAttribute('patient_id'));
            $branchId = (int) ($anesthesia->branch_id ?? $invoiceable->getAttribute('branch_id'));

            $invoice = $this->openInvoiceFor($invoiceable, $scope, [
                'patient_id' => $patientId,
                'branch_id' => $branchId,
            ]);

            $description = localize('global.operation_fee')
                .' — '.($operationType?->name ?? '#'.$anesthesia->id);

            $item = $invoice->items()
                ->where('billable_type', $anesthesia->getMorphClass())
                ->where('billable_id', $anesthesia->getKey())
                ->first();

            if ($item && $item->payment_status === InvoiceItem::PAYMENT_PAID) {
                return $invoice;
            }

            $payload = [
                'item_type' => $itemType,
                'description' => $description,
                'unit_price' => $price,
                'quantity' => 1,
                'amount' => $price,
                'billable_type' => $anesthesia->getMorphClass(),
                'billable_id' => $anesthesia->getKey(),
                'payment_status' => InvoiceItem::PAYMENT_UNPAID,
            ];

            if ($item) {
                $item->update($payload);
            } else {
                $invoice->items()->create($payload);
            }

            $invoice->recalculateTotals();

            return $invoice->fresh(['items']);
        });
    }

    public function openPharmacyInvoice(Model $invoiceable): Invoice
    {
        $scope = $invoiceable instanceof Hospitalization
            ? Invoice::SCOPE_HOSPITALIZATION_SERVICES
            : Invoice::SCOPE_PHARMACY;

        return $this->openInvoiceFor($invoiceable, $scope, [
            'patient_id' => (int) $invoiceable->getAttribute('patient_id'),
            'branch_id' => (int) $invoiceable->getAttribute('branch_id'),
        ]);
    }

    public function addCustomItem(
        Invoice $invoice,
        string $description,
        float $unitPrice,
        int $quantity = 1,
        ?Model $billable = null,
        string $itemType = InvoiceItem::TYPE_CUSTOM
    ): InvoiceItem {
        $unitPrice = max(0, $unitPrice);
        $quantity = max(1, $quantity);

        $item = $invoice->items()->create([
            'item_type' => $itemType,
            'description' => $description,
            'unit_price' => $unitPrice,
            'quantity' => $quantity,
            'amount' => $unitPrice * $quantity,
            'billable_type' => $billable?->getMorphClass(),
            'billable_id' => $billable?->getKey(),
            'payment_status' => InvoiceItem::PAYMENT_UNPAID,
        ]);

        $invoice->recalculateTotals();

        return $item;
    }

    public function issue(Invoice $invoice): Invoice
    {
        if ($invoice->status === Invoice::STATUS_CANCELLED) {
            throw new InvalidArgumentException(localize('global.invoice_cancelled'));
        }

        if ($invoice->items()->count() === 0) {
            throw new InvalidArgumentException(localize('global.invoice_has_no_items'));
        }

        if ($invoice->status === Invoice::STATUS_PAID) {
            return $invoice;
        }

        $invoice->forceFill([
            'status' => Invoice::STATUS_ISSUED,
            'issued_at' => $invoice->issued_at ?? now(),
        ])->save();

        return $invoice->fresh();
    }

    public function markPaid(Invoice $invoice, array $data = []): PaymentReceipt
    {
        return DB::transaction(function () use ($invoice, $data) {
            $invoice->refresh();

            if ($invoice->status === Invoice::STATUS_CANCELLED) {
                throw new InvalidArgumentException(localize('global.invoice_cancelled'));
            }

            if ($invoice->items()->count() === 0) {
                throw new InvalidArgumentException(localize('global.invoice_has_no_items'));
            }

            $counterId = isset($data['finance_counter_id']) ? (int) $data['finance_counter_id'] : 0;
            if ($counterId <= 0) {
                throw new InvalidArgumentException(localize('global.finance_counter_required'));
            }

            $counter = FinanceCounter::query()->whereKey($counterId)->where('is_active', true)->firstOrFail();
            if (! $counter->allowsScope((string) $invoice->billing_scope)) {
                throw new InvalidArgumentException(localize('global.finance_counter_scope_not_allowed'));
            }

            if ($invoice->status === Invoice::STATUS_DRAFT) {
                $this->issue($invoice);
                $invoice->refresh();
            }

            $amount = isset($data['amount'])
                ? max(0, (float) $data['amount'])
                : (float) $invoice->total;

            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'amount' => $amount,
                'method' => $data['method'] ?? 'cash',
                'notes' => $data['notes'] ?? null,
                'paid_at' => now(),
                'paid_by' => Auth::id(),
                'finance_counter_id' => $counter->id,
            ]);

            $this->ledger->recordIn($counter, $amount, $payment->id, $invoice->id);

            $invoice->items()
                ->where('payment_status', InvoiceItem::PAYMENT_UNPAID)
                ->update(['payment_status' => InvoiceItem::PAYMENT_PAID]);

            $this->unlockBillablesForInvoice($invoice);

            $invoice->forceFill([
                'status' => Invoice::STATUS_PAID,
                'paid_amount' => (float) $invoice->paid_amount + $amount,
                'paid_at' => now(),
            ])->save();

            $invoice->load([
                'patient:id,name,last_name',
                'invoiceable',
                'items',
                'branch:id,name',
            ]);

            $departmentName = null;
            if ($invoice->invoiceable instanceof Appointment) {
                $invoice->invoiceable->loadMissing('department:id,name');
                $departmentName = $invoice->invoiceable->department?->name;
            }

            return PaymentReceipt::create([
                'payment_id' => $payment->id,
                'invoice_id' => $invoice->id,
                'snapshot' => [
                    'invoice_uuid' => $invoice->uuid,
                    'billing_scope' => $invoice->billing_scope,
                    'invoiceable_type' => class_basename((string) $invoice->invoiceable_type),
                    'invoiceable_id' => $invoice->invoiceable_id,
                    'patient_name' => trim(($invoice->patient?->name ?? '').' '.($invoice->patient?->last_name ?? '')),
                    'branch_name' => $invoice->branch?->name,
                    'department_name' => $departmentName,
                    'finance_counter_name' => $counter->name,
                    'amount' => $payment->amount,
                    'method' => $payment->method,
                    'paid_at' => optional($payment->paid_at)->toDateTimeString(),
                    'items' => $invoice->items->map(fn (InvoiceItem $item) => [
                        'description' => $item->description,
                        'amount' => $item->amount,
                    ])->values()->all(),
                ],
            ]);
        });
    }

    private function unlockBillablesForInvoice(Invoice $invoice): void
    {
        $registrationMorph = (new PatientTestRegistration)->getMorphClass();
        $registrationIds = $invoice->items()
            ->where('billable_type', $registrationMorph)
            ->whereNotNull('billable_id')
            ->pluck('billable_id');

        if ($registrationIds->isNotEmpty()) {
            PatientTestRegistration::query()
                ->whereIn('id', $registrationIds)
                ->update(['payment_status' => InvoiceItem::PAYMENT_PAID]);
        }

        $bloodMorph = (new BloodBank)->getMorphClass();
        $bloodIds = $invoice->items()
            ->where('billable_type', $bloodMorph)
            ->whereNotNull('billable_id')
            ->pluck('billable_id');

        if ($bloodIds->isNotEmpty()) {
            BloodBank::query()
                ->whereIn('id', $bloodIds)
                ->update(['payment_status' => InvoiceItem::PAYMENT_PAID]);
        }
    }

    /**
     * @return array{0: Model, 1: string}
     */
    private function resolveRegistrationBilling(PatientTestRegistration $registration): array
    {
        $invoiceable = $registration->testable;
        if (! $invoiceable instanceof Model) {
            throw new InvalidArgumentException('Lab registration must belong to a billable parent.');
        }

        if ($invoiceable instanceof Hospitalization) {
            return [$invoiceable, Invoice::SCOPE_HOSPITALIZATION_SERVICES];
        }

        return [$invoiceable, Invoice::SCOPE_LAB];
    }

    /**
     * @return array{0: Model, 1: string, 2: string}
     */
    private function resolveBloodBilling(BloodBank $bloodBank): array
    {
        if ($bloodBank->appointment_id) {
            $appointment = Appointment::query()->findOrFail($bloodBank->appointment_id);

            return [$appointment, Invoice::SCOPE_BLOOD, InvoiceItem::TYPE_BLOOD_REQUEST];
        }

        if ($bloodBank->hospitalization_id) {
            $hospitalization = Hospitalization::query()->findOrFail($bloodBank->hospitalization_id);

            return [$hospitalization, Invoice::SCOPE_HOSPITALIZATION_SERVICES, InvoiceItem::TYPE_BLOOD_REQUEST];
        }

        throw new InvalidArgumentException('Blood request must be linked to appointment or hospitalization.');
    }

    /**
     * @return array{0: Model, 1: string, 2: string}
     */
    private function resolveOperationBilling(Anesthesia $anesthesia): array
    {
        if ($anesthesia->appointment_id) {
            $appointment = Appointment::query()->findOrFail($anesthesia->appointment_id);

            return [$appointment, Invoice::SCOPE_OPERATION, InvoiceItem::TYPE_OPERATION_FEE];
        }

        if ($anesthesia->hospitalization_id) {
            $hospitalization = Hospitalization::query()->findOrFail($anesthesia->hospitalization_id);

            return [$hospitalization, Invoice::SCOPE_HOSPITALIZATION_SERVICES, InvoiceItem::TYPE_OPERATION_FEE];
        }

        throw new InvalidArgumentException('Operation must be linked to appointment or hospitalization.');
    }
}