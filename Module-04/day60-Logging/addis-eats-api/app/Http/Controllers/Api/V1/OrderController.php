<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Domain\OrderStatus;
use App\Domain\PricingRule;
use App\Models\Dish;
use App\Models\Order as EloquentOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\V1\StoreOrderRequest;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
     /**
      * Cursor pagination is chosen here because:
      * - Order history is append-only (new orders appear at the top).
      * - Mobile clients use infinite scroll, not page numbers.
      * - Results remain stable even if new orders are inserted mid-paging.
      * - Constant O(1) performance regardless of dataset depth.
      */
     public function __construct(
          private readonly PricingRule $pricingRule,
     ) {}

     /**
      * List orders
      *
      * @group Orders
      * @queryParam per_page integer Results per page; maximum 100. Example: 15
      * @queryParam cursor string Opaque cursor returned by the previous page. Example: eyJ...
      * @response 200 {"data":[{"id":1,"area":"Bole","status":"placed","total":30000}],"next_page_url":null,"prev_page_url":null}
      */
    public function index(Request $request)
     {
          $perPage = min(
               $request->integer('per_page', 15) ?: 15,
               100,
          );

          $orders = EloquentOrder::query()
               ->orderBy('created_at', 'desc')
               ->orderBy('id', 'desc')
               ->cursorPaginate($perPage)
               ->withQueryString();

          return response()->json($orders);
     }

     /**
      * Place an order
      *
      * @group Orders
      * @bodyParam area string required Delivery area. Example: Bole
      * @bodyParam phone string required Customer phone number. Example: 0911223344
      * @bodyParam items array required At least one item; maximum 30. Example: [{"dish_id":1,"quantity":2}]
      * @bodyParam items.*.dish_id integer required Existing dish ID. Example: 1
      * @bodyParam items.*.quantity integer required Quantity from 1 to 50. Example: 2
      * @response 201 {"id":1,"area":"Bole","status":"placed","total":30000,"items":[]}
      * @response 422 {"error":{"code":"validation_failed","message":"The given data was invalid.","meta":{}}}
      */
    public function store(StoreOrderRequest $request)
     {
          $validated = $request->validated();

          $dishes = Dish::whereIn(
               'id',
               collect($validated['items'])->pluck('dish_id')
          )->get()->keyBy('id');

          $subtotal = collect($validated['items'])->sum(
               fn($item) => $dishes[$item['dish_id']]->price * $item['quantity']
          );

          $deliveryFee = $this->pricingRule->feeFor($validated['area']);

          $order = DB::transaction(function () use (
               $validated,
               $dishes,
               $subtotal,
               $deliveryFee
          ) {
               $order = EloquentOrder::create([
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

          // Log only after the transaction succeeds.
          Log::channel('api')->info('order.placed', [
               'order_id' => $order->id,
               'area' => $order->area,
               'total' => $order->total,
          ]);

          return response()->json($order->load('items.dish'), 201);
     }

     /**
      * Show an order
      *
      * @group Orders
      * @urlParam order integer required Order ID. Example: 1
      * @response 200 {"id":1,"area":"Bole","status":"placed","total":30000,"items":[]}
      * @response 404 {"error":{"code":"not_found","message":"The requested resource does not exist.","meta":{}}}
      */
    public function show(EloquentOrder $order)
     {
          return response()->json($order->load('items.dish'));
     }
}
