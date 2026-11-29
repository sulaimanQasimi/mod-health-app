<?php

namespace App\Support;

use App\Models\DepotRequest;
use App\Models\User;

class DepotRequestAuthorization
{
    /**
     * The depot that receives and processes submitted requests (source / from depot).
     */
    public static function processingDepotId(DepotRequest $depotRequest): ?int
    {
        return $depotRequest->source_depot_id ? (int) $depotRequest->source_depot_id : null;
    }

    public static function canProcess(User $user, DepotRequest $depotRequest, string $action): bool
    {
        $processingDepotId = self::processingDepotId($depotRequest);

        if (! $processingDepotId) {
            return false;
        }

        // Super admins may process any request.
        if ($user->hasRole(['super_admin', 'admin'])) {
            return true;
        }

        // Approve / reject / fulfill are source-depot actions only.
        // Pharmacy creators can submit/track, but never process — even for their own request.
        if (! $user->hasDepotAccess($processingDepotId)) {
            return false;
        }

        return $user->canPerformDepotAction($processingDepotId, $action);
    }
}
