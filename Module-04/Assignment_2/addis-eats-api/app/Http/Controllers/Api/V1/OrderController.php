<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\OrderStatus;
use App\Domain\PricingRule;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreOrderRequest;
use App\Http\Requests\V1\UpdateOrderRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Dish;
use App\Models\Order as EloquentOrder;
use App\Notifications\OrderPlaced;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function __construct(
        private readonly PricingRule $pricingRule,
    ) {
        $this->authorizeResource(EloquentOrder::class, 'order');
    }

    /**
     * List only orders visible to this caller.
     */
    public function index(Request $request)
    {
        $perPage = min(
            $request->integer('per_page', 15) ?: 15,
            100,
        );

        $orders = EloquentOrder::query()
            ->visibleTo($request->user())
            ->with('items.dish')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->cursorPaginate($perPage)
            ->withQueryString();

        return response()->json($orders);
    }

    /**
     * Place an order. Ownership is always taken from the authenticated user.
     */
    public function store(StoreOrderRequest $request)
    {
        $validated = $request->validated();

        $dishes = Dish::whereIn(
            'id',
            collect($validated['items'])->pluck('dish_id')
        )->get()->keyBy('id');

        $subtotal = collect($validated['items'])->sum(
            fn ($item) => $dishes[$item['dish_id']]->price * $item['quantity']
        );

        $deliveryFee = $this->pricingRule->feeFor($validated['area']);

        $order = DB::transaction(function () use (
            $request,
            $validated,
            $dishes,
            $subtotal,
            $deliveryFee
        ) {
            $order = EloquentOrder::create([
                'user_id' => $request->user()->id,
                'area' => $validated['area'],
                'status' => OrderStatus::Placed,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total' => $subtotal + $deliveryFee,
            ]);

            foreach ($validated['items'] as $item) {
                $dish = $dishes[$item['dish_id']];

                $order->items()->create([
                    'dish_id' => $dish->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $dish->price,
                ]);
            }

            return $order;
        });

        // Dispatch only after the order and its lines have committed.
        $order->load('items.dish', 'user');
        $order->user?->notify(new OrderPlaced($order));

        Log::channel('api')->info('order.placed', [
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'area' => $order->area,
            'total' => $order->total,
        ]);

        return response()->json($order->load('items.dish'), 201);
    }

    public function show(Request $request, EloquentOrder $order)
    {
        return response()->json($order->load('items.dish'));
    }

    public function update(UpdateOrderRequest $request, EloquentOrder $order)
    {
        $order->update($request->validated());

        return ApiResponse::ok($order->load('items.dish'));
    }

    public function destroy(EloquentOrder $order)
    {
        $order->delete();

        return ApiResponse::noContent();
    }

    /**
     * The policy deliberately returns 404 for another user's order.
     */
    public function cancel(EloquentOrder $order)
    {
        $this->authorize('cancel', $order);

        $order->update(['status' => OrderStatus::Cancelled]);
        $order->load('items.dish', 'user', 'driver');
        $order->user?->notify(new \App\Notifications\OrderCancelled($order));
        $order->driver?->notify(new \App\Notifications\OrderCancelled($order));
        \App\Models\User::query()
            ->where('role', \App\Domain\Role::Manager->value)
            ->get()
            ->each(fn ($manager) => $manager->notify(new \App\Notifications\OrderCancelled($order)));

        return ApiResponse::ok($order->refresh());
    }
}
