<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorFee extends Model
{
    /** Appointment (OPD) visit fee — not a row in operation_types. */
    public const OPERATION_TYPE_OPD = 'OPD';

    protected $fillable = [
        'doctor_id',
        'operation_type',
        'fee',
    ];

    protected $casts = [
        'fee' => 'decimal:2',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function isOpd(): bool
    {
        return $this->operation_type === self::OPERATION_TYPE_OPD;
    }

    public static function opdFeeForDoctor(?int $doctorId): float
    {
        if (! $doctorId) {
            return 0.0;
        }

        $fee = static::query()
            ->where('doctor_id', $doctorId)
            ->where('operation_type', self::OPERATION_TYPE_OPD)
            ->value('fee');

        return max(0, (float) ($fee ?? 0));
    }

    public static function feeForOperationType(?int $doctorId, int $operationTypeId): float
    {
        if (! $doctorId || $operationTypeId < 1) {
            return 0.0;
        }

        $fee = static::query()
            ->where('doctor_id', $doctorId)
            ->where('operation_type', (string) $operationTypeId)
            ->value('fee');

        return max(0, (float) ($fee ?? 0));
    }

    public function operationTypeRecord(): ?OperationType
    {
        if ($this->isOpd() || ! is_numeric($this->operation_type)) {
            return null;
        }

        return OperationType::query()->find((int) $this->operation_type);
    }
}