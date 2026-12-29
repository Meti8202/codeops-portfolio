<?php

namespace App\Notifications;

use App\Notifications\Concerns\QueuedOrderNotification;

class OrderDelivered extends QueuedOrderNotification
{
    protected function eventKey(): string { return 'order_delivered'; }
    protected function subject(): string { return "Order delivered — Addis Eats"; }
    protected function opening(): string { return "Your order has been marked as delivered."; }
}
