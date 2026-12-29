<?php

namespace App\Policies;

use App\Enum\UserRole;
use App\Models\Dish;
use App\Models\User;

class DishPolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Dish $dish): bool { return true; }
    public function create(User $user, ?int $restaurantId = null): bool
    {
        return $user->role === UserRole::Admin
            || ($user->role === UserRole::RestaurantOwner && $user->restaurant_id !== null && (int) $user->restaurant_id === (int) $restaurantId);
    }
    public function update(User $user, Dish $dish): bool
    {
        return $user->role === UserRole::Admin
            || ($user->role === UserRole::RestaurantOwner && (int) $user->restaurant_id === (int) $dish->restaurant_id);
    }
    public function delete(User $user, Dish $dish): bool { return $this->update($user, $dish); }
}
