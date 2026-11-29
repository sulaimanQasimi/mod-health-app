<?php

namespace App\Services;

use App\Models\Depot;
use App\Models\DepotRequest;
use App\Models\DepotRequestItem;
use App\Models\DepotRequestStatusLog;
use App\Models\DepotTransaction;
use App\Models\PharmacyFulfillment;
use App\Models\Unit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DepotRequestService
{
    public function __construct(
        private readonly DepotStockService $stockService
    ) {
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function syncItems(DepotRequest $request, array $items): void
    {
        $request->items()->delete();

        foreach (array_values($items) as $index => $item) {
            $request->items()->create([
                'medicine_id' => $item['medicine_id'] ?? null,
                'tool_id' => $item['tool_id'] ?? null,
                'unit_id' => $item['unit_id'] ?? null,
                'quantity' => (int) $item['quantity'],
                'batch_number' => $item['batch_number'] ?? null,
                'sort_order' => $index,
            ]);
        }
    }

    public function submit(DepotRequest $request): DepotRequest
    {
        if ($request->status !== DepotRequest::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => localize('global.depot.only_draft_can_be_submitted'),
            ]);
        }

        $request->loadCount('items');

        if ($request->items_count < 1) {
            throw ValidationException::withMessages([
                'items' => localize('global.depot.add_at_least_one_transfer_line'),
            ]);
        }

        $requestingDepot = $request->requestingDepot;
        if ($request->isPharmacyRequest()) {
            $pharmacy = $request->pharmacy;
            if (! $pharmacy) {
                throw ValidationException::withMessages([
                    'pharmacy_id' => localize('global.depot.destination_pharmacy_required'),
                ]);
            }
        } elseif (! $requestingDepot || ! $requestingDepot->is_active) {
            throw ValidationException::withMessages([
                'requesting_depot_id' => localize('global.depot.requesting_depot_must_be_active'),
            ]);
        }

        $sourceDepot = $request->sourceDepot;
        if (! $sourceDepot || ! $sourceDepot->is_active) {
            throw ValidationException::withMessages([
                'source_depot_id' => localize('global.depot.source_depot_must_be_active'),
            ]);
        }

        return $this->transition($request, DepotRequest::STATUS_PENDING, 'global.depot.workflow_note_submitted');
    }

    public function approve(DepotRequest $request): DepotRequest
    {
        if ($request->status !== DepotRequest::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => localize('global.depot.only_pending_can_be_approved'),
            ]);
        }

        return DB::transaction(function () use ($request) {
            $request = $this->transition($request, DepotRequest::STATUS_APPROVED, 'global.depot.workflow_note_approved');

            $request->update([
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            $request = $request->fresh();

            // Pharmacy requests: approval immediately moves stock into pharmacy incomes.
            if ($request->isPharmacyRequest()) {
                return $this->fulfill($request);
            }

            return $request;
        });
    }

    public function reject(DepotRequest $request, string $reason): DepotRequest
    {
        if ($request->status !== DepotRequest::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => localize('global.depot.only_pending_can_be_rejected'),
            ]);
        }

        return DB::transaction(function () use ($request, $reason) {
            $request->update(['rejection_reason' => $reason]);

            return $this->transition($request, DepotRequest::STATUS_REJECTED, $reason);
        });
    }

    public function fulfill(DepotRequest $request): DepotRequest
    {
        if ($request->status !== DepotRequest::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'status' => localize('global.depot.only_approved_can_be_fulfilled'),
            ]);
        }

        $request->load('items');

        if ($request->items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => localize('global.depot.no_transfer_lines_to_fulfill'),
            ]);
        }

        return DB::transaction(function () use ($request) {
            Depot::whereKey($request->source_depot_id)->lockForUpdate()->firstOrFail();

            if (! $request->isPharmacyRequest()) {
                Depot::whereKey($request->requesting_depot_id)->lockForUpdate()->firstOrFail();
            }

            foreach ($request->items as $item) {
                if ($item->depot_transaction_id) {
                    continue;
                }

                if ($request->isPharmacyRequest()) {
                    $this->fulfillPharmacyLine($request, $item);

                    continue;
                }

                $itemType = $item->itemType();
                $itemId = $itemType === DepotTransaction::ITEM_MEDICINE
                    ? (int) $item->medicine_id
                    : (int) $item->tool_id;

                $this->stockService->lockLedger((int) $request->source_depot_id, $itemType, $itemId);
                $this->stockService->ensureAvailable($itemType, (int) $request->source_depot_id, $itemId, (int) $item->quantity);

                $transaction = DepotTransaction::create([
                    'depot_id' => $request->source_depot_id,
                    'from_depot_id' => $request->source_depot_id,
                    'to_depot_id' => $request->requesting_depot_id,
                    'depot_request_id' => $request->id,
                    'medicine_id' => $item->medicine_id,
                    'tool_id' => $item->tool_id,
                    'unit_id' => $item->unit_id,
                    'batch_number' => $item->batch_number,
                    'quantity' => $item->quantity,
                    'type' => DepotTransaction::TYPE_DEPOT_TO_DEPOT,
                    'transaction_type' => 'transfer',
                    'status' => DepotTransaction::STATUS_COMPLETED,
                    'notes' => $request->notes,
                    'user_id' => Auth::id(),
                ]);

                $item->update(['depot_transaction_id' => $transaction->id]);
            }

            $request->update([
                'fulfilled_by' => Auth::id(),
                'fulfilled_at' => now(),
            ]);

            return $this->transition($request, DepotRequest::STATUS_FULFILLED, 'global.depot.workflow_note_fulfilled');
        });
    }

    private function fulfillPharmacyLine(DepotRequest $request, DepotRequestItem $item): void
    {
        $medicineId = (int) $item->medicine_id;
        $quantity = (int) $item->quantity;

        $this->stockService->lockLedger((int) $request->source_depot_id, DepotTransaction::ITEM_MEDICINE, $medicineId);
        $this->stockService->ensureAvailable(
            DepotTransaction::ITEM_MEDICINE,
            (int) $request->source_depot_id,
            $medicineId,
            $quantity
        );

        $transactionNumber = DepotTransaction::nextTransactionNumber();
        $transactionDate = now()->toDateString();

        $fulfillment = PharmacyFulfillment::create([
            'medicine_id' => $medicineId,
            'unit_type' => ! empty($item->unit_id) ? optional(Unit::find($item->unit_id))->name : null,
            'amount' => (string) $quantity,
            'form_no' => $transactionNumber,
            'date' => $transactionDate,
            'pharmacy_id' => $request->pharmacy_id,
            'depot_id' => $request->source_depot_id,
            'depot_request_id' => $request->id,
            'user_id' => Auth::id(),
        ]);

        $transaction = DepotTransaction::create([
            'from_depot_id' => $request->source_depot_id,
            'depot_id' => $request->source_depot_id,
            'pharmacy_id' => $request->pharmacy_id,
            'depot_request_id' => $request->id,
            'medicine_id' => $medicineId,
            'unit_id' => $item->unit_id,
            'batch_number' => $item->batch_number,
            'quantity' => $quantity,
            'transaction_date' => $transactionDate,
            'transaction_number' => $transactionNumber,
            'type' => DepotTransaction::TYPE_DEPOT_TO_PHARMACY,
            'transaction_type' => 'out',
            'status' => DepotTransaction::STATUS_COMPLETED,
            'notes' => $request->notes,
            'user_id' => Auth::id(),
            'transactionable_type' => PharmacyFulfillment::class,
            'transactionable_id' => $fulfillment->id,
        ]);

        $item->update(['depot_transaction_id' => $transaction->id]);
    }

    public function cancel(DepotRequest $request): DepotRequest
    {
        if (! in_array($request->status, [DepotRequest::STATUS_DRAFT, DepotRequest::STATUS_PENDING, DepotRequest::STATUS_APPROVED], true)) {
            throw ValidationException::withMessages([
                'status' => localize('global.depot.request_cannot_be_cancelled'),
            ]);
        }

        return $this->transition($request, DepotRequest::STATUS_CANCELLED, 'global.depot.workflow_note_cancelled');
    }

    private function transition(DepotRequest $request, string $toStatus, ?string $notes = null): DepotRequest
    {
        $fromStatus = $request->status;

        $request->update(['status' => $toStatus]);

        DepotRequestStatusLog::create([
            'depot_request_id' => $request->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'user_id' => Auth::id(),
            'notes' => $notes,
        ]);

        return $request->fresh();
    }
}
