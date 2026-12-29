<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Order $order)
    {
        $this->order->loadMissing('items.dish', 'user');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Order #{$this->order->id} confirmed — Addis Eats",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.orders.event',
            with: [
                'order' => $this->order,
                'opening' => "We have received your order #{$this->order->id}.",
                'trackingUrl' => url('/api/v1/orders/'.$this->order->id),
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
