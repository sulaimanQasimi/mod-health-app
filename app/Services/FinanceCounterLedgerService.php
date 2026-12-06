<?php

namespace App\Services;

use App\Models\FinanceCounter;
use App\Models\FinanceCounterLedgerEntry;
use Illuminate\Support\Facades\DB;

class FinanceCounterLedgerService
{
    public function recordIn(
        FinanceCounter $counter,
        float $amount,
        ?int $paymentId = null,
        ?int $invoiceId = null,
        ?string $notes = null,
    ): FinanceCounterLedgerEntry {
        return $this->record($counter, FinanceCounterLedgerEntry::DIRECTION_IN, $amount, $paymentId, $invoiceId, $notes);
    }

    public function recordOut(
        FinanceCounter $counter,
        float $amount,
        ?string $notes = null,
    ): FinanceCounterLedgerEntry {
        return $this->record($counter, FinanceCounterLedgerEntry::DIRECTION_OUT, $amount, null, null, $notes);
    }

    private function record(
        FinanceCounter $counter,
        string $direction,
        float $amount,
        ?int $paymentId,
        ?int $invoiceId,
        ?string $notes,
    ): FinanceCounterLedgerEntry {
        $amount = max(0, round($amount, 2));

        return DB::transaction(function () use ($counter, $direction, $amount, $paymentId, $invoiceId, $notes) {
            $entry = FinanceCounterLedgerEntry::create([
                'finance_counter_id' => $counter->id,
                'direction' => $direction,
                'amount' => $amount,
                'payment_id' => $paymentId,
                'invoice_id' => $invoiceId,
                'notes' => $notes,
            ]);

            $locked = FinanceCounter::query()->whereKey($counter->id)->lockForUpdate()->firstOrFail();
            $balance = (float) $locked->current_balance;
            $balance += $direction === FinanceCounterLedgerEntry::DIRECTION_IN ? $amount : -$amount;
            $locked->forceFill(['current_balance' => $balance])->save();

            return $entry;
        });
    }
}