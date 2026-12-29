<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Order;
use App\Notifications\OrderAccepted;
use App\Notifications\OrderDelivered;
use App\Notifications\OrderStatusChanged;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderStatusController extends Controller
{
    public function __invoke(Request $request, Order $order)
    {
        $this->authorize('updateStatus', $order);

        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                Rule::in([
                    OrderStatus::Preparing->value,
                    OrderStatus::OnTheWay->value,
                    OrderStatus::Delivered->value,
                ]),
            ],
        ]);

        $order->update(['status' => $validated['status']]);
        $order->load('items.dish', 'user', 'driver');

        $notification = match ($validated['status']) {
            OrderStatus::Preparing->value => new OrderAccepted($order),
            OrderStatus::Delivered->value => new OrderDelivered($order),
            default => new OrderStatusChanged($order),
        };

        $order->user?->notify($notification);

        return ApiResponse::ok($order->load('items.dish'));
    }
}
