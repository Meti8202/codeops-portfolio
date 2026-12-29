<?php

namespace App\Notifications;

use DateTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

class PasswordResetRequested extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;
    public array $backoff = [10, 30, 120, 600];

    public function __construct(public readonly string $resetUrl) { $this->afterCommit(); }

    public function retryUntil(): DateTime { return now()->addHour(); }

    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reset your Addis Eats password')
            ->line('A password reset was requested for your account.')
            ->action('Reset password', $this->resetUrl)
            ->line('If you did not request this, you can safely ignore this email.');
    }

    public function failed(Throwable $exception): void
    {
        Log::error('notification.failed', [
            'event' => 'password_reset_requested',
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
        ]);
    }
}
