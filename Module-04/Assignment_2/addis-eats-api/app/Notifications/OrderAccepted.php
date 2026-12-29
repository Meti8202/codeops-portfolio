<?php

namespace App\Notifications;

use App\Notifications\Concerns\QueuedOrderNotification;

class OrderAccepted extends QueuedOrderNotification
{
    protected function eventKey(): string { return 'order_accepted'; }
    protected function subject(): string { return "Order accepted — Addis Eats"; }
    protected function opening(): string { return "The restaurant has accepted your order."; }
}
