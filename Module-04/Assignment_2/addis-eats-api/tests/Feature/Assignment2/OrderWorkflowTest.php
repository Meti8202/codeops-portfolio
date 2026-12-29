<?php

namespace Tests\Feature\Assignment2;

use App\Actions\Orders\PlaceOrderAction;
use App\Actions\Orders\TransitionOrderStatusAction;
use App\Actions\Payments\ConfirmPaymentAction;
use App\Enum\OrderStatus;
use App\Enum\UserRole;
use App\Events\OrderPlaced;
use App\Exceptions\DomainConflictException;
use App\Models\Dish;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_uses_database_prices_and_creates_item_snapshots(): void
    {
        $restaurant = Restaurant::factory()->create();
        $dish = Dish::factory()->create(['restaurant_id' => $restaurant->id, 'price' => 1250]);
        $user = User::factory()->create(['role' => UserRole::Customer]);

        $order = app(PlaceOrderAction::class)->execute($user->id, $restaurant->id, 'Bole', [
            ['dish_id' => $dish->id, 'quantity' => 3],
        ]);

        $this->assertSame(3750, $order->total_amount);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id, 'dish_id' => $dish->id,
            'quantity' => 3, 'unit_price' => 1250, 'line_total' => 3750,
        ]);
    }

    public function test_mixed_restaurant_dishes_conflict_without_partial_order(): void
    {
        $one = Restaurant::factory()->create();
        $two = Restaurant::factory()->create();
        $a = Dish::factory()->create(['restaurant_id' => $one->id]);
        $b = Dish::factory()->create(['restaurant_id' => $two->id]);
        $user = User::factory()->create(['role' => UserRole::Customer]);

        try {
            app(PlaceOrderAction::class)->execute($user->id, $one->id, 'Bole', [
                ['dish_id' => $a->id, 'quantity' => 1],
                ['dish_id' => $b->id, 'quantity' => 1],
            ]);
            $this->fail('Expected a domain conflict.');
        } catch (DomainConflictException) {
            $this->assertDatabaseCount('orders', 0);
            $this->assertDatabaseCount('order_items', 0);
        }
    }

    public function test_order_status_rejects_skipped_transitions(): void
    {
        $user = User::factory()->create(['role' => UserRole::Customer]);
        $restaurant = Restaurant::factory()->create();
        $order = Order::query()->create([
            'user_id' => $user->id, 'restaurant_id' => $restaurant->id,
            'area' => 'Bole', 'delivery_area' => 'Bole', 'status' => OrderStatus::Placed,
            'subtotal' => 100, 'delivery_fee' => 0, 'total' => 100, 'total_amount' => 100,
        ]);

        $this->expectException(DomainConflictException::class);
        app(TransitionOrderStatusAction::class)->execute($order, OrderStatus::Delivered);
    }

    public function test_order_api_ignores_spoofed_total_amount(): void
    {
        $restaurant = Restaurant::factory()->create();
        $dish = Dish::factory()->create(['restaurant_id' => $restaurant->id, 'price' => 900]);
        $user = User::factory()->create(['role' => UserRole::Customer]);
        \Laravel\Sanctum\Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/v1/orders', [
            'restaurant_id' => $restaurant->id,
            'delivery_area' => 'Bole',
            'total_amount' => 1,
            'items' => [['dish_id' => $dish->id, 'quantity' => 2]],
        ])->assertCreated();

        $this->assertSame(1800, (int) $response->json('total_amount'));
    }

    public function test_status_endpoint_returns_conflict_for_skipped_transition(): void
    {
        $restaurant = Restaurant::factory()->create();
        $owner = User::factory()->create(['role' => UserRole::RestaurantOwner, 'restaurant_id' => $restaurant->id]);
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $order = Order::query()->create([
            'user_id' => $customer->id, 'restaurant_id' => $restaurant->id,
            'area' => 'Bole', 'delivery_area' => 'Bole', 'status' => OrderStatus::Placed,
            'subtotal' => 100, 'delivery_fee' => 0, 'total' => 100, 'total_amount' => 100,
        ]);
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['*']);
        $this->patchJson('/api/v1/orders/'.$order->id.'/status', ['status' => 'delivered'])->assertStatus(409);
    }

    public function test_duplicate_paid_webhook_reference_is_idempotent(): void
    {
        $user = User::factory()->create(['role' => UserRole::Customer]);
        $restaurant = Restaurant::factory()->create();
        $order = Order::query()->create([
            'user_id' => $user->id, 'restaurant_id' => $restaurant->id,
            'area' => 'Bole', 'delivery_area' => 'Bole', 'status' => OrderStatus::Placed,
            'subtotal' => 500, 'delivery_fee' => 0, 'total' => 500, 'total_amount' => 500,
        ]);

        app(ConfirmPaymentAction::class)->execute($order->id, 'TB-unique-001', 500);
        app(ConfirmPaymentAction::class)->execute($order->id, 'TB-unique-001', 500);

        $this->assertDatabaseCount('payment_transactions', 1);
        $this->assertDatabaseHas('payment_transactions', ['reference' => 'TB-unique-001', 'status' => 'paid']);
    }
}
