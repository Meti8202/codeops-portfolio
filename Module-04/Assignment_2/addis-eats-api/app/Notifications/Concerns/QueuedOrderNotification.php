<?php

namespace App\Notifications\Concerns;

use App\Models\Order;
use App\Models\User;
use App\Enum\UserRole;
use DateTime;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

abstract class QueuedOrderNotification extends Notification implements \Illuminate\Contracts\Queue\ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [10, 30, 120, 600];

    public function __construct(public readonly Order $order)
    {
        $this->afterCommit();
    }

    abstract protected function eventKey(): string;

    abstract protected function subject(): string;

    abstract protected function opening(): string;

    public function retryUntil(): DateTime
    {
        return now()->addHour();
    }

    public function via(object $notifiable): array
    {
        $channels = ['database'];

        $mailEvents = [
            'order_placed',
            'order_delivered',
            'order_cancelled',
            'payment_failed',
        ];

        $isCustomer = $notifiable instanceof User
            && $notifiable->role === UserRole::Customer;

        if (
            $notifiable instanceof User
            && $isCustomer
            && in_array($this->eventKey(), $mailEvents, true)
            && $notifiable->wants('order_updates', 'mail')
        ) {
            $channels[] = 'mail';
        }

        // SMS is intentionally disabled by default. A Vonage transport is not
        // added until the project has consent, credentials and a funded account.
        if ($notifiable instanceof User && $notifiable->wants('order_updates', 'sms')) {
            Log::notice('notification.sms_requested_but_not_configured', [
                'user_id' => $notifiable->id,
                'order_id' => $this->order->id,
            ]);
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order->loadMissing('items.dish');

        return (new MailMessage)
            ->subject($this->subject())
            ->markdown('mail.orders.event', [
                'order' => $order,
                'opening' => $this->opening(),
                'trackingUrl' => url('/api/v1/orders/'.$order->id),
            ]);
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => $this->eventKey(),
            'order_id' => $this->order->id,
            'status' => $this->order->status?->value ?? (string) $this->order->status,
            'area' => $this->order->area,
            'total' => $this->order->total,
            'message' => $this->opening(),
        ];
    }

    public function failed(Throwable $exception): void
    {
        Log::error('notification.failed', [
            'event' => $this->eventKey(),
            'order_id' => $this->order->id,
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
        ]);
    }
}
