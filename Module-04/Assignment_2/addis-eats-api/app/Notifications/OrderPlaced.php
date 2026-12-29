<?php

namespace App\Notifications;

use App\Notifications\Concerns\QueuedOrderNotification;

class OrderPlaced extends QueuedOrderNotification
{
    protected function eventKey(): string { return 'order_placed'; }
    protected function subject(): string { return "Order #{$this->order->id} received — Addis Eats"; }
    protected function opening(): string { return "We have received your order #{$this->order->id} and the restaurant is getting ready to prepare it."; }
}
