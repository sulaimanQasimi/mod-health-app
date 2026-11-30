<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Hospitalization;
use App\Models\ICU;
use App\Models\InvoiceItem;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\SaleItem;
use App\Models\Stock;
use App\Support\PackQuantity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PharmacyDispenseService
{
    public function __construct(
        private readonly StockService $stocks,
        private readonly InvoiceService $invoices,
    ) {
    }

    public function deliverItem(
        PrescriptionItem $item,
        bool $delivered = true,
        ?int $packs = null,
        ?int $units = null,
        ?string $batchNumber = null,
    ): PrescriptionItem {
        if (! $delivered) {
            $item->loadMissing('saleItems');
            if ($item->saleItems->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'is_delivered' => __('global.cannot_undeliver_dispensed_item'),
                ]);
            }

            return tap($item)->update(['is_delivered' => false]);
        }

        return DB::transaction(function () use ($item, $packs, $units, $batchNumber) {
            /** @var PrescriptionItem $locked */
            $locked = PrescriptionItem::query()
                ->whereKey($item->id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked->load([
                'prescription.appointment',
                'prescription.patient',
                'prescription.pharmacy',
                'selectedAlternative.medicine:id,name,units_per_pack,unit_id',
                'medicine:id,name,units_per_pack,unit_id',
                'saleItems',
            ]);

            if ($locked->is_delivered || $locked->saleItems->isNotEmpty()) {
                if (! $locked->is_delivered) {
                    $locked->update(['is_delivered' => true]);
                }

                return $locked->fresh(['saleItems.stock', 'medicine']);
            }

            $prescription = $locked->prescription;
            $pharmacy = $this->resolvePharmacy($prescription);
            $medicine = $this->resolveMedicine($locked);
            $unitsPerPack = $medicine->unitsPerPack();

            $batches = $this->stocks->batchesForLocation(
                Stock::LOCATION_PHARMACY,
                (int) $pharmacy->id,
                (int) $medicine->id
            );

            $resolvedBatch = $this->resolveBatchNumber($batches, $batchNumber);

            if ($packs === null && $units === null) {
                $requestedUnits = $this->resolveQuantity($locked);
                $split = PackQuantity::fromUnits($requestedUnits, $unitsPerPack);
                $linePacks = $split['packs'];
                $lineUnits = $split['units'];
                if ($linePacks < 1 && $lineUnits < 1) {
                    $linePacks = 0;
                    $lineUnits = max(1, $requestedUnits);
                }
                $qtyUnits = $requestedUnits;
            } else {
                $linePacks = $packs ?? 0;
                $lineUnits = $units ?? 0;
                $qtyUnits = PackQuantity::toUnits($linePacks, $lineUnits, $unitsPerPack);
            }

            if ($resolvedBatch !== null) {
                $batchQty = collect($batches)
                    ->firstWhere('batch_number', $resolvedBatch)['qty_on_hand'] ?? 0;
                if ((int) $batchQty < $qtyUnits) {
                    throw ValidationException::withMessages([
                        'batch_number' => __('global.prescription_insufficient_pharmacy_stock', [
                            'available' => (int) $batchQty,
                            'requested' => $qtyUnits,
                        ]),
                    ]);
                }
            }

            $soldLots = $this->stocks->sellFromPharmacy(
                $pharmacy,
                $medicine,
                $qtyUnits,
                $linePacks,
                $lineUnits,
                $resolvedBatch,
                $locked
            );

            $invoiceable = $this->resolveInvoiceable($prescription);
            $invoice = $this->invoices->openInvoiceFor($invoiceable, [
                'patient_id' => (int) ($prescription->patient_id ?? $invoiceable->getAttribute('patient_id')),
                'branch_id' => (int) ($prescription->branch_id ?? $invoiceable->getAttribute('branch_id')),
            ]);

            $medicineName = $medicine->name ?? '#'.$locked->id;

            foreach ($soldLots as $lot) {
                $saleItem = SaleItem::query()->create([
                    'prescription_item_id' => $locked->id,
                    'stock_id' => $lot['stock']->id,
                    'medicine_id' => $medicine->id,
                    'batch_number' => $lot['batch_number'],
                    'packs' => $lot['packs'],
                    'units' => $lot['units'],
                    'qty_units' => $lot['qty_units'],
                    'units_per_pack' => $lot['units_per_pack'],
                    'unit_sale_price' => $lot['unit_sale_price'],
                    'pack_price' => $lot['pack_price'],
                    'amount' => round($lot['unit_sale_price'] * $lot['qty_units'], 2),
                    'user_id' => auth()->id(),
                ]);

                $invoiceItem = $this->invoices->addCustomItem(
                    $invoice,
                    localize('global.pharmacy_medicine').' — '.$medicineName.' ('.$lot['batch_number'].')',
                    (float) $lot['unit_sale_price'],
                    (int) $lot['qty_units'],
                    $locked,
                    InvoiceItem::TYPE_PHARMACY_MEDICINE
                );

                $saleItem->forceFill(['invoice_item_id' => $invoiceItem->id])->save();
            }

            $locked->update(['is_delivered' => true]);

            return $locked->fresh(['saleItems.stock', 'medicine']);
        });
    }

    /**
     * @param  array<int, string|null>  $batchByItemId  prescription_item_id => batch_number
     */
    public function deliverAll(Prescription $prescription, array $batchByItemId = []): Prescription
    {
        return DB::transaction(function () use ($prescription, $batchByItemId) {
            $prescription->load([
                'prescriptionItems.selectedAlternative.medicine:id,name,units_per_pack,unit_id',
                'prescriptionItems.medicine:id,name,units_per_pack,unit_id',
                'prescriptionItems.saleItems',
                'appointment',
                'pharmacy',
            ]);

            foreach ($prescription->prescriptionItems as $item) {
                $batchNumber = $batchByItemId[(int) $item->id] ?? null;

                if ($item->selectedAlternative) {
                    if ($item->selectedAlternative->is_delivered != '1') {
                        $this->deliverItem($item, true, null, null, $batchNumber);
                        $item->selectedAlternative->update(['is_delivered' => '1']);
                    }
                    continue;
                }

                if (! $item->is_delivered) {
                    $this->deliverItem($item, true, null, null, $batchNumber);
                }
            }

            return $prescription->fresh(['prescriptionItems.saleItems']);
        });
    }

    /**
     * @param  list<array{batch_number: string, qty_on_hand: int, expiry_date: ?string, units_per_pack: int}>  $batches
     */
    private function resolveBatchNumber(array $batches, ?string $batchNumber): ?string
    {
        if (count($batches) > 1) {
            $normalized = trim((string) $batchNumber);
            if ($normalized === '') {
                throw ValidationException::withMessages([
                    'batch_number' => __('global.batch_selection_required'),
                ]);
            }

            $exists = collect($batches)->contains(
                fn (array $batch) => (string) $batch['batch_number'] === $normalized
            );

            if (! $exists) {
                throw ValidationException::withMessages([
                    'batch_number' => __('global.batch_selection_required'),
                ]);
            }

            return $normalized;
        }

        if (count($batches) === 1) {
            return (string) $batches[0]['batch_number'];
        }

        return $batchNumber !== null && trim($batchNumber) !== '' ? trim($batchNumber) : null;
    }

    private function resolveMedicine(PrescriptionItem $item): Medicine
    {
        $medicine = $item->selectedAlternative?->medicine ?? $item->medicine;
        if (! $medicine) {
            throw ValidationException::withMessages([
                'medicine_id' => 'Medicine is required to dispense.',
            ]);
        }

        return $medicine;
    }

    private function resolvePharmacy(Prescription $prescription): Pharmacy
    {
        if ($prescription->pharmacy) {
            return $prescription->pharmacy;
        }

        $userPharmacy = auth()->user()?->activePharmacies()->first();
        if ($userPharmacy) {
            $prescription->forceFill(['pharmacy_id' => $userPharmacy->id])->save();

            return $userPharmacy;
        }

        throw ValidationException::withMessages([
            'pharmacy_id' => localize('global.pharmacy_required_for_dispense') ?: 'Pharmacy is required to dispense.',
        ]);
    }

    private function resolveQuantity(PrescriptionItem $item): int
    {
        $rawAmount = (string) ($item->selectedAlternative?->amount ?? $item->amount ?? '');
        if (preg_match('/\d+/', $rawAmount, $matches) !== 1) {
            return 1;
        }

        $qty = (int) $matches[0];

        return $qty > 0 ? $qty : 1;
    }

    private function resolveInvoiceable(Prescription $prescription): Model
    {
        if ($prescription->appointment_id) {
            return Appointment::query()->findOrFail($prescription->appointment_id);
        }

        if ($prescription->hospitalization_id) {
            return Hospitalization::query()->findOrFail($prescription->hospitalization_id);
        }

        if ($prescription->i_c_u_id) {
            return ICU::query()->findOrFail($prescription->i_c_u_id);
        }

        return $prescription;
    }
}
