<?php

namespace App\Notifications;

use App\Notifications\Concerns\QueuedOrderNotification;

class PaymentFailed extends QueuedOrderNotification
{
    protected function eventKey(): string { return 'payment_failed'; }
    protected function subject(): string { return "Payment needs attention — Addis Eats"; }
    protected function opening(): string { return "Your payment could not be completed."; }
}
