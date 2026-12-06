<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SplitLegacyInvoicesCommand extends Command
{
    protected $signature = 'finance:split-legacy-invoices {--dry-run : Report without writing}';

    protected $description = 'Split mixed legacy invoices into scoped billing invoices';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $query = Invoice::query()
            ->where(function ($q) {
                $q->where('billing_scope', Invoice::SCOPE_LEGACY)
                    ->orWhereNull('billing_scope');
            })
            ->with('items');

        $count = 0;

        foreach ($query->cursor() as $invoice) {
            if ($invoice->items->isEmpty()) {
                continue;
            }

            $groups = $invoice->items->groupBy(fn (InvoiceItem $item) => Invoice::scopeForItemType($item->item_type));

            if ($groups->count() <= 1 && $groups->keys()->first() !== Invoice::SCOPE_LEGACY) {
                if (! $dryRun) {
                    $invoice->update(['billing_scope' => $groups->keys()->first()]);
                }
                $count++;

                continue;
            }

            foreach ($groups as $scope => $items) {
                if ($scope === Invoice::SCOPE_LEGACY) {
                    $scope = Invoice::SCOPE_APPOINTMENT_FEE;
                }

                if ($dryRun) {
                    $this->line("Invoice #{$invoice->id} → scope {$scope} ({$items->count()} items)");
                    $count++;

                    continue;
                }

                DB::transaction(function () use ($invoice, $scope, $items) {
                    $target = Invoice::query()
                        ->where('invoiceable_type', $invoice->invoiceable_type)
                        ->where('invoiceable_id', $invoice->invoiceable_id)
                        ->where('billing_scope', $scope)
                        ->whereIn('status', [Invoice::STATUS_DRAFT, Invoice::STATUS_ISSUED, Invoice::STATUS_PAID])
                        ->where('id', '!=', $invoice->id)
                        ->first();

                    if (! $target) {
                        $target = $invoice->replicate(['uuid', 'status', 'subtotal', 'total', 'paid_amount', 'issued_at', 'paid_at']);
                        $target->uuid = (string) \Illuminate\Support\Str::uuid();
                        $target->billing_scope = $scope;
                        $target->status = $invoice->status;
                        $target->subtotal = 0;
                        $target->total = 0;
                        $target->paid_amount = 0;
                        $target->save();
                    }

                    InvoiceItem::query()
                        ->whereIn('id', $items->pluck('id'))
                        ->update(['invoice_id' => $target->id]);

                    $target->recalculateTotals();

                    if ($invoice->id !== $target->id) {
                        $invoice->refresh();
                        if ($invoice->items()->count() === 0) {
                            $invoice->forceFill(['status' => Invoice::STATUS_CANCELLED])->save();
                        } else {
                            $invoice->recalculateTotals();
                        }
                    }
                });

                $count++;
            }
        }

        $this->info($dryRun ? "Would process {$count} scope group(s)." : "Processed {$count} scope group(s).");

        return self::SUCCESS;
    }
}