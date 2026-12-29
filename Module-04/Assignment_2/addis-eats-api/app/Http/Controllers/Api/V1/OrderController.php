<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Orders\PlaceOrderAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreOrderRequest;
use App\Models\Order;
use App\Queries\ListOrdersQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(Request $request, ListOrdersQuery $query): JsonResponse
    {
        Gate::authorize('viewAny', Order::class);
        return response()->json($query->execute($request));
    }

    public function store(StoreOrderRequest $request, PlaceOrderAction $action): JsonResponse
    {
        Gate::authorize('create', Order::class);
        $data = $request->validated();
        return response()->json($action->execute($request->user()->id, $data['restaurant_id'], $data['delivery_area'], $data['items']), 201);
    }

    public function show(Order $order): JsonResponse
    {
        Gate::authorize('view', $order);
        return response()->json($order->load('items.dish', 'restaurant'));
    }
}
