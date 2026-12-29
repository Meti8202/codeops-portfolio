<?php

namespace App\Policies;

use App\Domain\OrderStatus;
use App\Domain\Role;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OrderPolicy
{
    /**
     * Managers may perform every order action.
     * Return null for everyone else so the specific policy method runs.
     */
    public function before(User $user, string $ability): ?bool
    {
        return $user->role === Role::Manager ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Order $order): Response
    {
        return $user->id === $order->user_id
            || $user->id === $order->driver_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return $user->role === Role::Customer;
    }

    public function update(User $user, Order $order): Response
    {
        if ($user->id !== $order->user_id) {
            return Response::denyAsNotFound();
        }

        if ($user->role !== Role::Customer || $order->status !== OrderStatus::Placed) {
            return Response::deny('Only the owner may edit an order while it is still placed.');
        }

        return Response::allow();
    }

    public function delete(User $user, Order $order): bool
    {
        return false;
    }

    public function updateStatus(User $user, Order $order): Response
    {
        return $user->role === Role::Driver && $user->id === $order->driver_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function cancel(User $user, Order $order): Response
    {
        if ($user->id !== $order->user_id) {
            return Response::denyAsNotFound();
        }

        if ($order->status !== OrderStatus::Placed) {
            return Response::deny(
                'An order can only be cancelled before it is prepared.'
            );
        }

        return Response::allow();
    }
}
