<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class FinanceCounter extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'branch_id',
        'name',
        'code',
        'is_active',
        'allowed_scopes',
        'current_balance',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'allowed_scopes' => 'array',
        'current_balance' => 'decimal:2',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (FinanceCounter $model) {
            $user = Auth::user();
            $model->created_by = $user->id ?? $model->created_by ?? 0;
        });

        static::updating(function (FinanceCounter $model) {
            $user = Auth::user();
            $model->updated_by = $user->id ?? 0;
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(FinanceCounterLedgerEntry::class);
    }

    public function allowsScope(string $scope): bool
    {
        $scopes = $this->allowed_scopes ?? [];

        return in_array($scope, $scopes, true);
    }

    public static function allBillingScopes(): array
    {
        return [
            Invoice::SCOPE_APPOINTMENT_FEE,
            Invoice::SCOPE_LAB,
            Invoice::SCOPE_PHARMACY,
            Invoice::SCOPE_BLOOD,
            Invoice::SCOPE_OPERATION,
            Invoice::SCOPE_HOSPITALIZATION_ROOM,
            Invoice::SCOPE_HOSPITALIZATION_SERVICES,
        ];
    }
}