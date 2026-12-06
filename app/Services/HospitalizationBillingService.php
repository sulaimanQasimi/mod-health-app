<?php

namespace App\Services;

use App\Models\Hospitalization;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class HospitalizationBillingService
{
    public function __construct(private readonly InvoiceService $invoices)
    {
    }

    public function syncRoomCharges(Hospitalization $hospitalization): ?Invoice
    {
        $hospitalization->loadMissing(['room:id,name,daily_rate', 'patient:id']);

        if (! $hospitalization->room_id || ! $hospitalization->room) {
            return null;
        }

        $dailyRate = max(0, (float) ($hospitalization->room->daily_rate ?? 0));
        if ($dailyRate <= 0) {
            return null;
        }

        $nights = $this->nightsOccupied($hospitalization);
        if ($nights < 1) {
            $nights = 1;
        }

        return DB::transaction(function () use ($hospitalization, $dailyRate, $nights) {
            $invoice = $this->invoices->openInvoiceFor(
                $hospitalization,
                Invoice::SCOPE_HOSPITALIZATION_ROOM,
                [
                    'patient_id' => (int) $hospitalization->patient_id,
                    'branch_id' => (int) $hospitalization->branch_id,
                ]
            );

            $amount = round($dailyRate * $nights, 2);
            $roomName = $hospitalization->room->name ?? '#'.$hospitalization->room_id;
            $description = localize('global.hospitalization_room_charge')
                .' — '.$roomName
                .' — '.$nights.' '.localize('global.nights');

            $item = $invoice->items()
                ->where('item_type', InvoiceItem::TYPE_HOSPITALIZATION_ROOM_DAY)
                ->where('billable_type', $hospitalization->getMorphClass())
                ->where('billable_id', $hospitalization->getKey())
                ->first();

            if ($item && $item->payment_status === InvoiceItem::PAYMENT_PAID) {
                return $invoice;
            }

            $payload = [
                'item_type' => InvoiceItem::TYPE_HOSPITALIZATION_ROOM_DAY,
                'description' => $description,
                'unit_price' => $dailyRate,
                'quantity' => $nights,
                'amount' => $amount,
                'billable_type' => $hospitalization->getMorphClass(),
                'billable_id' => $hospitalization->getKey(),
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

    public function nightsOccupied(Hospitalization $hospitalization): int
    {
        $start = Carbon::parse($hospitalization->created_at)->startOfDay();
        $end = $hospitalization->discharged_at
            ? Carbon::parse($hospitalization->discharged_at)->startOfDay()
            : Carbon::today();

        $days = $start->diffInDays($end);
        if ($days < 1 && ! $start->isSameDay($end)) {
            return 1;
        }

        return max(1, (int) $days);
    }
}