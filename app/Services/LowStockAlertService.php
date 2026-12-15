<?php

namespace App\Services;

use App\Models\Depot;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\Stock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LowStockAlertService
{
    /**
     * Medicines at depot/pharmacy locations with total on-hand units at or below their minimum.
     *
     * @return Collection<int, array{
     *     medicine_id: int,
     *     medicine_name: string,
     *     location_type: string,
     *     location_id: int,
     *     location_name: string|null,
     *     total_units: int,
     *     min_stock_units: int
     * }>
     */
    public function alerts(?string $locationType = null, ?int $locationId = null): Collection
    {
        $defaultMin = max(0, (int) config('inventory.default_min_stock_units', 10));

        $query = DB::table('stocks')
            ->join('medicines', 'medicines.id', '=', 'stocks.medicine_id')
            ->whereNull('stocks.deleted_at')
            ->whereIn('stocks.location_type', [Stock::LOCATION_DEPOT, Stock::LOCATION_PHARMACY])
            ->selectRaw('
                stocks.medicine_id,
                medicines.name as medicine_name,
                stocks.location_type,
                stocks.location_id,
                SUM(stocks.qty_on_hand) as total_units,
                COALESCE(medicines.min_stock_units, ?) as min_stock_units
            ', [$defaultMin])
            ->groupBy('stocks.medicine_id', 'medicines.name', 'stocks.location_type', 'stocks.location_id', 'medicines.min_stock_units');

        if ($locationType) {
            $query->where('stocks.location_type', $locationType);
        }

        if ($locationId) {
            $query->where('stocks.location_id', $locationId);
        }

        $rows = $query->havingRaw('SUM(stocks.qty_on_hand) <= COALESCE(medicines.min_stock_units, ?)', [$defaultMin])
            ->orderBy('medicines.name')
            ->get();

        $depotNames = Depot::query()->pluck('name', 'id');
        $pharmacyNames = Pharmacy::query()->pluck('name', 'id');

        return collect($rows)->map(function ($row) use ($depotNames, $pharmacyNames) {
            $locationName = match ($row->location_type) {
                Stock::LOCATION_DEPOT => $depotNames[$row->location_id] ?? null,
                Stock::LOCATION_PHARMACY => $pharmacyNames[$row->location_id] ?? null,
                default => null,
            };

            return [
                'medicine_id' => (int) $row->medicine_id,
                'medicine_name' => (string) $row->medicine_name,
                'location_type' => (string) $row->location_type,
                'location_id' => (int) $row->location_id,
                'location_name' => $locationName,
                'total_units' => (int) $row->total_units,
                'min_stock_units' => (int) $row->min_stock_units,
            ];
        });
    }

    /**
     * @return array<string, int> keyed by "{location_type}:{location_id}:{medicine_id}"
     */
    public function totalsByLocationMedicine(?string $locationType = null, ?int $locationId = null): array
    {
        $query = Stock::query()
            ->selectRaw('medicine_id, location_type, location_id, SUM(qty_on_hand) as total_units')
            ->whereIn('location_type', [Stock::LOCATION_DEPOT, Stock::LOCATION_PHARMACY])
            ->groupBy('medicine_id', 'location_type', 'location_id');

        if ($locationType) {
            $query->where('location_type', $locationType);
        }

        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        $map = [];
        foreach ($query->get() as $row) {
            $map["{$row->location_type}:{$row->location_id}:{$row->medicine_id}"] = (int) $row->total_units;
        }

        return $map;
    }

    public function isMedicineLowAtLocation(Medicine $medicine, string $locationType, int $locationId, int $totalUnits): bool
    {
        $defaultMin = max(0, (int) config('inventory.default_min_stock_units', 10));
        $min = max(0, (int) ($medicine->min_stock_units ?? $defaultMin));

        return $totalUnits <= $min;
    }
}