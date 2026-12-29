<?php

namespace App\Notifications;

use App\Notifications\Concerns\QueuedOrderNotification;

class DriverAssigned extends QueuedOrderNotification
{
    protected function eventKey(): string { return 'driver_assigned'; }
    protected function subject(): string { return "Driver assigned — Addis Eats"; }
    protected function opening(): string { return "A driver has been assigned to your order."; }
}
