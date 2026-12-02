<?php

namespace App\Services\Reports\General;

use Carbon\CarbonInterface;

/**
 * Immutable, already-validated filter set for the general report.
 * Dates are Gregorian instants (the request layer converts from Jalali).
 */
final class GeneralReportFilters
{
    public function __construct(
        public readonly ?int $branchId = null,
        public readonly ?CarbonInterface $dateFrom = null,
        public readonly ?CarbonInterface $dateTo = null,
        public readonly ?int $departmentId = null,
    ) {
    }

    /**
     * Stable string used as part of the cache key.
     */
    public function cacheKey(): string
    {
        return md5(json_encode([
            $this->branchId,
            $this->dateFrom?->toDateTimeString(),
            $this->dateTo?->toDateTimeString(),
            $this->departmentId,
        ]));
    }
}
