<?php

namespace App\Actions\Orders;

use App\Enum\OrderStatus;
use App\Exceptions\DomainConflictException;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

final class TransitionOrderStatusAction
{
    public function execute(Order $order, OrderStatus $next): Order
    {
        return DB::transaction(function () use ($order, $next) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $current = $locked->status;
            if (! $current->canTransitionTo($next)) {
                throw new DomainConflictException('invalid_order_transition', "Order cannot transition from {$current->value} to {$next->value}.");
            }
            $locked->update(['status' => $next]);
            return $locked->refresh()->load('items.dish', 'user');
        }, attempts: 3);
    }
}
