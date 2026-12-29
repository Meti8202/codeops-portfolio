<?php

namespace App\Policies;

use App\Domain\Role;
use App\Models\Restaurant;
use App\Models\User;

class RestaurantPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->role === Role::Manager ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Restaurant $restaurant): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Restaurant $restaurant): bool
    {
        return false;
    }

    public function delete(User $user, Restaurant $restaurant): bool
    {
        return false;
    }
}
