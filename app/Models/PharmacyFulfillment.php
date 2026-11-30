<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PharmacyFulfillment extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'medicine_id',
        'unit_type',
        'amount',
        'form_no',
        'date',
        'form',
        'pharmacy_id',
        'depot_id',
        'depot_request_id',
        'user_id',
        'created_by',
        'updated_by',
        'deleted_by'
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public static function boot()
    {
        parent::boot();
        
        self::creating(function ($model) {
            $user = Auth::user();
            $model->created_by = $user->id ?? 0;
        });

        self::updating(function ($model) {
            $user = Auth::user();
            $model->updated_by = $user->id ?? 0;
        });

        self::deleting(function ($model) {
            $user = Auth::user();
            $model->deleted_by = $user->id ?? 0;
            $model->save();
            
            // Delete the physical file when model is deleted
            if ($model->form && Storage::disk('public')->exists($model->form)) {
                Storage::disk('public')->delete($model->form);
            }
        });
    }

    /**
     * Get the medicine that this fulfillment is for
     */
    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    /**
     * Get the pharmacy that this fulfillment belongs to
     */
    public function pharmacy()
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function depot()
    {
        return $this->belongsTo(Depot::class);
    }

    public function depotRequest()
    {
        return $this->belongsTo(DepotRequest::class);
    }

    /**
     * On-hand pharmacy quantity: fulfillments received minus completed prescriptions.
     * Matches the pharmacy stock page (موجودی ادویه), not the supplying depot ledger.
     */
    public static function availableMedicineStock(int $pharmacyId, int $medicineId): int
    {
        $safeAmount = "
            CASE
                WHEN TRIM(COALESCE(%s, '')) REGEXP '^[0-9]{1,15}([.][0-9]{1,2})?$'
                THEN CAST(TRIM(%s) AS DECIMAL(18,2))
                ELSE 0
            END
        ";
        $incomeExpr = sprintf($safeAmount, 'amount', 'amount');
        $outcomeExpr = sprintf(
            $safeAmount,
            'COALESCE(pai.amount, pi.amount)',
            'COALESCE(pai.amount, pi.amount)'
        );

        $income = (int) static::query()
            ->where('pharmacy_id', $pharmacyId)
            ->where('medicine_id', $medicineId)
            ->sum(DB::raw($incomeExpr));

        $outcome = DB::selectOne("
            SELECT COALESCE(SUM({$outcomeExpr}), 0) AS total
            FROM prescriptions p
            INNER JOIN prescription_items pi
                ON pi.prescription_id = p.id
                AND pi.deleted_at IS NULL
            LEFT JOIN prescription_alternative_items pai
                ON pai.prescription_item_id = pi.id
                AND pai.prescription_id = pi.prescription_id
                AND pai.is_selected = 1
                AND pai.deleted_at IS NULL
            WHERE p.deleted_at IS NULL
              AND p.is_completed = 1
              AND p.pharmacy_id = ?
              AND COALESCE(pai.medicine_id, pi.medicine_id) = ?
        ", [$pharmacyId, $medicineId]);

        return $income - (int) ($outcome->total ?? 0);
    }

    /**
     * Get the user who created this fulfillment
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the user who created this record
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who updated this record
     */
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Get the user who deleted this record
     */
    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /**
     * Get the full URL for the form PDF file
     */
    public function getFormUrlAttribute()
    {
        if ($this->form) {
            return Storage::disk('public')->url($this->form);
        }
        return null;
    }

    /**
     * Delete the physical form file
     */
    public function deleteFormFile()
    {
        if ($this->form && Storage::disk('public')->exists($this->form)) {
            Storage::disk('public')->delete($this->form);
        }
    }
}
