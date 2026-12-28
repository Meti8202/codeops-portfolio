<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\OrderStatus;
use App\Domain\PricingRule;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreOrderRequest;
use App\Models\Dish;
use App\Models\Order as EloquentOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function __construct(
        private readonly PricingRule $pricingRule,
    ) {}

    /**
     * List authenticated user's orders.
     */
    public function index(Request $request)
    {
        $perPage = min(
            $request->integer('per_page', 15) ?: 15,
            100,
        );

        $orders = $request->user()
            ->orders()
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->cursorPaginate($perPage)
            ->withQueryString();

        return response()->json($orders);
    }

    /**
     * Place an order.
     */
    public function store(StoreOrderRequest $request)
    {
        $validated = $request->validated();

        $dishes = Dish::whereIn(
            'id',
            collect($validated['items'])->pluck('dish_id')
        )->get()->keyBy('id');

        $subtotal = collect($validated['items'])->sum(
            fn ($item) => $dishes[$item['dish_id']]->price
                 * $item['quantity']
        );

        $deliveryFee = $this->pricingRule->feeFor(
            $validated['area']
        );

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

        Log::channel('api')->info('order.placed', [
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'area' => $order->area,
            'total' => $order->total,
        ]);

        return response()->json(
            $order->load('items.dish'),
            201
        );
    }

    /**
     * Show an order belonging to the authenticated user.
     */
    public function show(Request $request, EloquentOrder $order)
    {
        abort_unless(
            $order->user_id === $request->user()->id,
            404
        );

        return response()->json(
            $order->load('items.dish')
        );
    }
}
