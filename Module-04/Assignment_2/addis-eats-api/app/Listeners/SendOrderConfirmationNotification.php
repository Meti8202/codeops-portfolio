<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendOrderConfirmationNotification implements ShouldQueue
{
    use InteractsWithQueue;
    public int $tries = 3;
    public array $backoff = [10, 60];

    public function handle(OrderPlaced $event): void
    {
        $event->order->loadMissing('user', 'items.dish');
        $event->order->user?->notify(new \App\Notifications\OrderPlaced($event->order));
    }

    public function failed(OrderPlaced $event, \Throwable $exception): void
    {
        Log::error('order_confirmation_listener_failed', [
            'order_id' => $event->order->id,
            'exception' => $exception->getMessage(),
        ]);
    }
}
