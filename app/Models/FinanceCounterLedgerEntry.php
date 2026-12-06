<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class FinanceCounterLedgerEntry extends Model
{
    public const DIRECTION_IN = 'in';

    public const DIRECTION_OUT = 'out';

    protected $fillable = [
        'finance_counter_id',
        'direction',
        'amount',
        'payment_id',
        'invoice_id',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (FinanceCounterLedgerEntry $model) {
            $user = Auth::user();
            $model->created_by = $user->id ?? $model->created_by ?? 0;
        });
    }

    public function financeCounter(): BelongsTo
    {
        return $this->belongsTo(FinanceCounter::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}