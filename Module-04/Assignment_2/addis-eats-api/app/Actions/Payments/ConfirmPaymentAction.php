<?php

namespace App\Actions\Payments;

use App\Events\PaymentConfirmed;
use App\Exceptions\DomainConflictException;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;

final class ConfirmPaymentAction
{
    public function execute(int $orderId, string $reference, int $amount, string $gateway = 'telebirr'): PaymentTransaction
    {
        return DB::transaction(function () use ($orderId, $reference, $amount, $gateway) {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $payment = PaymentTransaction::query()->where('reference', $reference)->lockForUpdate()->first();
            if ($payment && (int) $payment->order_id !== $order->id) {
                throw new DomainConflictException('payment_reference_conflict', 'Payment reference is already associated with another order.');
            }
            if ($amount !== (int) $order->total_amount) {
                throw new DomainConflictException('payment_amount_mismatch', 'Payment amount does not match the order total.');
            }
            if ($payment?->status === 'paid') return $payment;
            $payment ??= new PaymentTransaction();
            $payment->fill(['order_id' => $order->id, 'gateway' => $gateway, 'reference' => $reference, 'idempotency_key' => $reference, 'amount' => $amount, 'status' => 'paid', 'processed_at' => now()]);
            $payment->save();
            DB::afterCommit(fn () => PaymentConfirmed::dispatch($order));
            return $payment;
        }, attempts: 3);
    }
}
