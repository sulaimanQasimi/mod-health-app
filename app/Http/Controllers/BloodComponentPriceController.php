<?php

namespace App\Http\Controllers;

use App\Models\BloodComponentPrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BloodComponentPriceController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless(
            $request->user()->hasRole(['admin', 'super_admin'])
            || $request->user()->can('Finance.Manage')
            || $request->user()->can('BloodBank.Request-show'),
            403
        );

        $branchId = (int) $request->user()->branch_id;
        $existing = BloodComponentPrice::query()
            ->where('branch_id', $branchId)
            ->get()
            ->keyBy('component_type');

        $rows = collect(BloodComponentPrice::componentTypes())
            ->map(fn (string $type) => [
                'component_type' => $type,
                'unit_price' => (string) ($existing->get($type)?->unit_price ?? '0'),
            ])
            ->values()
            ->all();

        return Inertia::render('Finance/BloodPrices/Index', [
            'prices' => $rows,
            'urls' => [
                'index' => route('finance.blood-prices.index'),
                'update' => route('finance.blood-prices.update'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(
            $request->user()->hasRole(['admin', 'super_admin'])
            || $request->user()->can('Finance.Manage'),
            403
        );

        $validated = $request->validate([
            'prices' => 'required|array',
            'prices.*.component_type' => 'required|string|in:'.implode(',', BloodComponentPrice::componentTypes()),
            'prices.*.unit_price' => 'nullable|numeric|min:0',
        ]);

        $branchId = (int) $request->user()->branch_id;

        foreach ($validated['prices'] as $row) {
            BloodComponentPrice::query()->updateOrCreate(
                [
                    'branch_id' => $branchId,
                    'component_type' => $row['component_type'],
                ],
                [
                    'unit_price' => max(0, (float) ($row['unit_price'] ?? 0)),
                ]
            );
        }

        return redirect()
            ->back()
            ->with('success', localize('global.updated_successfully'));
    }
}