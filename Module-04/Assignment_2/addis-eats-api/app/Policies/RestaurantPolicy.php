<?php

namespace App\Policies;

use App\Enum\UserRole;
use App\Models\Restaurant;
use App\Models\User;

class RestaurantPolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Restaurant $restaurant): bool { return true; }
    public function create(User $user): bool { return $user->role === UserRole::Admin; }
    public function update(User $user, Restaurant $restaurant): bool
    {
        return $user->role === UserRole::Admin || ($user->role === UserRole::RestaurantOwner && (int) $user->restaurant_id === (int) $restaurant->id);
    }
    public function delete(User $user, Restaurant $restaurant): bool { return $this->update($user, $restaurant); }
}
