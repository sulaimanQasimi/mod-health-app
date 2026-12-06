<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class BloodComponentPrice extends Model
{
    protected $fillable = [
        'branch_id',
        'component_type',
        'unit_price',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
    ];

    public static function componentTypes(): array
    {
        return ['RBC', 'PRBC', 'Fresh', 'Platelets', 'Plasma', 'Whole Blood'];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (BloodComponentPrice $model) {
            $user = Auth::user();
            $model->created_by = $user->id ?? 0;
        });

        static::updating(function (BloodComponentPrice $model) {
            $user = Auth::user();
            $model->updated_by = $user->id ?? 0;
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public static function unitPriceFor(int $branchId, ?string $componentType): float
    {
        if ($componentType === null || $componentType === '') {
            return 0;
        }

        $price = static::query()
            ->where('branch_id', $branchId)
            ->where('component_type', $componentType)
            ->value('unit_price');

        return max(0, (float) ($price ?? 0));
    }
}