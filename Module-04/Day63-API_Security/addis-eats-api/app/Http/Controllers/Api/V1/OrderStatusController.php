<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Order;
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

        return ApiResponse::ok($order->load('items.dish'));
    }
}
