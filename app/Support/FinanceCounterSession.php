<?php

namespace App\Support;

use App\Models\FinanceCounter;
use App\Models\User;
use Illuminate\Support\Facades\Session;

class FinanceCounterSession
{
    public const SESSION_KEY = 'active_finance_counter_id';

    public static function activeCounterId(?User $user = null): ?int
    {
        $sessionId = Session::get(self::SESSION_KEY);
        if ($sessionId) {
            return (int) $sessionId;
        }

        $user = $user ?? auth()->user();
        if ($user?->finance_counter_id) {
            return (int) $user->finance_counter_id;
        }

        return null;
    }

    public static function activeCounter(?User $user = null): ?FinanceCounter
    {
        $id = self::activeCounterId($user);
        if (! $id) {
            return null;
        }

        $user = $user ?? auth()->user();

        return FinanceCounter::query()
            ->whereKey($id)
            ->where('is_active', true)
            ->when($user && ! $user->hasRole(['admin', 'super_admin']), function ($q) use ($user) {
                $branchId = $user->resolveBranchId();
                if ($branchId) {
                    $q->where('branch_id', $branchId);
                }
            })
            ->first();
    }

    public static function setActive(int $financeCounterId): void
    {
        Session::put(self::SESSION_KEY, $financeCounterId);
    }

    public static function clear(): void
    {
        Session::forget(self::SESSION_KEY);
    }
}