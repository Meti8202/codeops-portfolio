<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Orders\TransitionOrderStatusAction;
use App\Enum\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OrderStatusController extends Controller
{
    public function __invoke(Request $request, Order $order, TransitionOrderStatusAction $action): JsonResponse
    {
        Gate::authorize('updateStatus', $order);
        $data = $request->validate(['status' => ['required', Rule::in([OrderStatus::Preparing->value, OrderStatus::OnTheWay->value, OrderStatus::Delivered->value])]]);
        return response()->json($action->execute($order, OrderStatus::from($data['status'])));
    }
}
