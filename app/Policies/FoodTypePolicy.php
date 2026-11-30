<?php

namespace App\Policies;

use App\Models\FoodType;
use App\Models\User;

class FoodTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('FoodType.Show');
    }

    public function view(User $user, FoodType $foodType): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('FoodType.Create');
    }

    public function update(User $user, FoodType $foodType): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('FoodType.Edit');
    }

    public function delete(User $user, FoodType $foodType): bool
    {
        return $user->hasRole(['super_admin', 'admin'])
            || $user->hasPermissionTo('FoodType.Delete');
    }
}
