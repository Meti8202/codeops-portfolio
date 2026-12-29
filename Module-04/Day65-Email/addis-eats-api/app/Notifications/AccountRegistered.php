<?php

namespace App\Notifications;

use DateTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

class AccountRegistered extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;
    public array $backoff = [10, 30, 120, 600];

    public function __construct() { $this->afterCommit(); }

    public function retryUntil(): DateTime { return now()->addHour(); }

    public function via(object $notifiable): array
    {
        return $notifiable->wants('account', 'mail') ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Welcome to Addis Eats')
            ->greeting('Selam '.$notifiable->name.',')
            ->line('Your Addis Eats account is ready.')
            ->line('You can now browse restaurants and place an order.');
    }

    public function failed(Throwable $exception): void
    {
        Log::error('notification.failed', [
            'event' => 'account_registered',
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
        ]);
    }
}
