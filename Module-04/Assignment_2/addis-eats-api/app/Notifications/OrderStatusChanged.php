<?php

namespace App\Notifications;

use App\Notifications\Concerns\QueuedOrderNotification;

class OrderStatusChanged extends QueuedOrderNotification
{
    protected function eventKey(): string { return 'order_status_changed'; }
    protected function subject(): string { return "Order #{$this->order->id} update — Addis Eats"; }
    protected function opening(): string { return "Your order #{$this->order->id} is now ".($this->order->status?->label() ?? 'updated')."."; }
}
