<?php

namespace Tests\Unit;

use App\Models\Hospitalization;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Services\FinanceCounterLedgerService;
use App\Services\HospitalizationBillingService;
use App\Services\InvoiceService;
use Tests\TestCase;

class ScopedBillingTest extends TestCase
{
    public function test_scope_for_item_type_maps_correctly(): void
    {
        $this->assertSame(Invoice::SCOPE_LAB, Invoice::scopeForItemType(InvoiceItem::TYPE_LAB_TEST));
        $this->assertSame(Invoice::SCOPE_PHARMACY, Invoice::scopeForItemType(InvoiceItem::TYPE_PHARMACY_MEDICINE));
        $this->assertSame(Invoice::SCOPE_BLOOD, Invoice::scopeForItemType(InvoiceItem::TYPE_BLOOD_REQUEST));
        $this->assertSame(
            Invoice::SCOPE_HOSPITALIZATION_ROOM,
            Invoice::scopeForItemType(InvoiceItem::TYPE_HOSPITALIZATION_ROOM_DAY),
        );
    }

    public function test_nights_occupied_minimum_one_day(): void
    {
        $service = new HospitalizationBillingService(
            new InvoiceService(new FinanceCounterLedgerService())
        );

        $hospitalization = new Hospitalization;
        $hospitalization->created_at = now()->subHours(6);
        $hospitalization->discharged_at = null;

        $this->assertGreaterThanOrEqual(1, $service->nightsOccupied($hospitalization));
    }
}