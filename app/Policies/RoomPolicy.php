<?php

namespace App\Policies;

use App\Models\Hospitalization;
use App\Models\Room;
use App\Models\User;

class RoomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Room.Show');
    }

    public function view(User $user, Room $room): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Room.Show')
            || $user->hasPermissionTo('Room.Show');
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Room.Create');
    }

    public function update(User $user, Room $room): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Room.Edit');
    }

    public function delete(User $user, Room $room): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('Room.Delete');
    }

    /**
     * Access the hospitalization room-management page (list rooms/beds).
     */
    public function manageAny(User $user): bool
    {
        if (! $user->hasPermissionTo('Hospitalization.Manage-rooms')) {
            return false;
        }

        if (Hospitalization::userBypassesDepartmentScope($user)) {
            return true;
        }

        return $user->department_id !== null;
    }

    /**
     * View/manage a specific room in hospitalization room-management.
     */
    public function manage(User $user, Room $room): bool
    {
        if (! $this->manageAny($user)) {
            return false;
        }

        if ((int) $room->branch_id !== (int) $user->branch_id) {
            return false;
        }

        if (Hospitalization::userBypassesDepartmentScope($user)) {
            return true;
        }

        return $room->department_id !== null
            && (int) $room->department_id === (int) $user->department_id;
    }
}
