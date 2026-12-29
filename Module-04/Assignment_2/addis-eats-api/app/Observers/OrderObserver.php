<?php

namespace App\Observers;

use App\Models\Order;
use App\Notifications\DriverAssigned;

class OrderObserver
{
    public function updated(Order $order): void
    {
        if (! $order->wasChanged('driver_id') || ! $order->driver_id) {
            return;
        }

        $order->loadMissing('user', 'driver', 'items.dish');

        $notification = new DriverAssigned($order);

        $order->user?->notify($notification);
        $order->driver?->notify($notification);
    }
}
