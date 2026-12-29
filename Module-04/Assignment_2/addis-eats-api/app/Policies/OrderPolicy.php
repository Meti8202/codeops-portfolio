<?php

namespace App\Policies;

use App\Enum\UserRole;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Order $order): bool
    {
        return $user->role === UserRole::Admin
            || ($user->role === UserRole::Customer && $order->user_id === $user->id)
            || ($user->role === UserRole::RestaurantOwner && $user->restaurant_id !== null && (int) $order->restaurant_id === (int) $user->restaurant_id);
    }
    public function create(User $user): bool { return $user->role === UserRole::Customer; }
    public function update(User $user, Order $order): bool
    {
        return $user->role === UserRole::Admin
            || ($user->role === UserRole::RestaurantOwner && (int) $order->restaurant_id === (int) $user->restaurant_id);
    }
    public function updateStatus(User $user, Order $order): bool { return $this->update($user, $order); }
}
