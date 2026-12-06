<?php

namespace App\Console\Commands;

use App\Models\Hospitalization;
use App\Services\HospitalizationBillingService;
use Illuminate\Console\Command;

class SyncHospitalizationRoomChargesCommand extends Command
{
    protected $signature = 'finance:sync-hospitalization-rooms';

    protected $description = 'Refresh room charges for active hospitalizations';

    public function handle(HospitalizationBillingService $billing): int
    {
        $updated = 0;

        Hospitalization::query()
            ->where(function ($q) {
                $q->where('is_discharged', 0)->orWhereNull('is_discharged');
            })
            ->whereNotNull('room_id')
            ->orderBy('id')
            ->chunkById(50, function ($rows) use ($billing, &$updated) {
                foreach ($rows as $hospitalization) {
                    $billing->syncRoomCharges($hospitalization);
                    $updated++;
                }
            });

        $this->info("Synced room charges for {$updated} hospitalization(s).");

        return self::SUCCESS;
    }
}