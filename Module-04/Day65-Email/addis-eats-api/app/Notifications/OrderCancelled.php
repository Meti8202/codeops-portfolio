<?php

namespace App\Notifications;

use App\Notifications\Concerns\QueuedOrderNotification;

class OrderCancelled extends QueuedOrderNotification
{
    protected function eventKey(): string { return 'order_cancelled'; }
    protected function subject(): string { return "Order cancelled — Addis Eats"; }
    protected function opening(): string { return "Your order has been cancelled."; }
}
