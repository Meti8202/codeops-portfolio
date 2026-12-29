<?php

namespace App\Actions\Orders;

use App\Enum\OrderStatus;
use App\Events\OrderPlaced;
use App\Exceptions\DomainConflictException;
use App\Models\Dish;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

final class PlaceOrderAction
{
    public function execute(int $userId, int $restaurantId, string $deliveryArea, array $items): Order
    {
        return DB::transaction(function () use ($userId, $restaurantId, $deliveryArea, $items) {
            $ids = collect($items)->pluck('dish_id')->map(fn ($id) => (int) $id)->unique()->values();
            $dishes = Dish::query()->whereKey($ids)->lockForUpdate()->get()->keyBy('id');

            if ($dishes->count() !== $ids->count()) {
                throw new DomainConflictException('dish_unavailable', 'One or more requested dishes do not exist.');
            }
            foreach ($dishes as $dish) {
                if ((int) $dish->restaurant_id !== $restaurantId) {
                    throw new DomainConflictException('restaurant_mismatch', 'All dishes must belong to the selected restaurant.');
                }
            }

            $total = 0;
            foreach ($items as $item) {
                $total += (int) $dishes[(int) $item['dish_id']]->price * (int) $item['quantity'];
            }

            $order = Order::query()->create([
                'user_id' => $userId,
                'restaurant_id' => $restaurantId,
                'delivery_area' => $deliveryArea,
                'area' => $deliveryArea,
                'status' => OrderStatus::Placed,
                'subtotal' => $total,
                'delivery_fee' => 0,
                'total' => $total,
                'total_amount' => $total,
            ]);

            foreach ($items as $item) {
                $dish = $dishes[(int) $item['dish_id']];
                $quantity = (int) $item['quantity'];
                $order->items()->create([
                    'dish_id' => $dish->id,
                    'quantity' => $quantity,
                    'unit_price' => $dish->price,
                    'line_total' => $dish->price * $quantity,
                ]);
            }

            $order->load('items.dish', 'user');
            DB::afterCommit(fn () => OrderPlaced::dispatch($order));
            return $order;
        }, attempts: 3);
    }
}
