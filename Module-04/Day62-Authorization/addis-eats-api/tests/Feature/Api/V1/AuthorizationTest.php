<?php

namespace Tests\Feature\Api\V1;

use App\Domain\OrderStatus;
use App\Domain\Role;
use App\Models\Dish;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function user(Role $role): User
    {
        return User::factory()->create([
            'role' => $role,
        ]);
    }

    private function orderFor(User $customer, ?User $driver = null): Order
    {
        return Order::create([
            'user_id' => $customer->id,
            'driver_id' => $driver?->id,
            'area' => 'Bole',
            'status' => OrderStatus::Placed,
            'subtotal' => 20000,
            'delivery_fee' => 4500,
            'total' => 24500,
        ]);
    }

    public function test_dish_reads_remain_public_but_writes_are_manager_only(): void
    {
        $this->getJson('/api/v1/dishes')
            ->assertOk();

        $customer = $this->user(Role::Customer);

        Sanctum::actingAs($customer, ['*']);

        $this->postJson('/api/v1/dishes', [
            'name' => 'Test Dish',
            'restaurant' => 'Test Restaurant',
            'price' => 20000,
            'is_fasting' => false,
            'area' => 'Bole',
        ])->assertForbidden();

        $manager = $this->user(Role::Manager);

        Sanctum::actingAs($manager, ['*']);

        $this->postJson('/api/v1/dishes', [
            'name' => 'Test Dish',
            'restaurant' => 'Test Restaurant',
            'price' => 20000,
            'is_fasting' => false,
            'area' => 'Bole',
        ])->assertCreated();
    }

    public function test_customer_order_list_contains_only_their_orders(): void
    {
        $customer = $this->user(Role::Customer);
        $other = $this->user(Role::Customer);

        $own = $this->orderFor($customer);
        $this->orderFor($other);

        Sanctum::actingAs($customer, ['*']);

        $response = $this->getJson('/api/v1/orders')
            ->assertOk();

        $visibleIds = collect($response->json('data'))
            ->pluck('id')
            ->all();

        $this->assertSame([$own->id], $visibleIds);
    }

    public function test_driver_order_list_contains_only_assigned_orders(): void
    {
        $driver = $this->user(Role::Driver);
        $customer = $this->user(Role::Customer);
        $otherDriver = $this->user(Role::Driver);

        $assigned = $this->orderFor($customer, $driver);
        $this->orderFor($customer, $otherDriver);

        Sanctum::actingAs($driver, ['*']);

        $response = $this->getJson('/api/v1/orders')
            ->assertOk();

        $visibleIds = collect($response->json('data'))
            ->pluck('id')
            ->all();

        $this->assertSame([$assigned->id], $visibleIds);
    }

    public function test_manager_can_list_all_orders(): void
    {
        $manager = $this->user(Role::Manager);
        $first = $this->user(Role::Customer);
        $second = $this->user(Role::Customer);

        $a = $this->orderFor($first);
        $b = $this->orderFor($second);

        Sanctum::actingAs($manager, ['*']);

        $response = $this->getJson('/api/v1/orders')
            ->assertOk();

        $visibleIds = collect($response->json('data'))
            ->pluck('id')
            ->all();

        $this->assertEqualsCanonicalizing(
            [$a->id, $b->id],
            $visibleIds
        );
    }

    public function test_customer_can_view_own_order_but_not_another_customers_order(): void
    {
        $customer = $this->user(Role::Customer);
        $other = $this->user(Role::Customer);

        $own = $this->orderFor($customer);
        $foreign = $this->orderFor($other);

        Sanctum::actingAs($customer, ['*']);

        $this->getJson('/api/v1/orders/' . $own->id)
            ->assertOk();

        $this->getJson('/api/v1/orders/' . $foreign->id)
            ->assertNotFound();
    }

    public function test_customer_can_update_own_placed_order_only(): void
    {
        $customer = $this->user(Role::Customer);
        $other = $this->user(Role::Customer);

        $own = $this->orderFor($customer);
        $foreign = $this->orderFor($other);

        Sanctum::actingAs($customer, ['*']);

        $this->patchJson('/api/v1/orders/' . $own->id, [
            'area' => 'Piassa',
        ])->assertOk();

        $this->patchJson('/api/v1/orders/' . $foreign->id, [
            'area' => 'Piassa',
        ])->assertNotFound();

        $own->update([
            'status' => OrderStatus::Preparing,
        ]);

        $this->patchJson('/api/v1/orders/' . $own->id, [
            'area' => 'Bole',
        ])->assertForbidden();
    }

    public function test_only_assigned_driver_or_manager_can_update_order_status(): void
    {
        $customer = $this->user(Role::Customer);
        $driver = $this->user(Role::Driver);
        $otherDriver = $this->user(Role::Driver);

        $order = $this->orderFor($customer, $driver);

        Sanctum::actingAs($otherDriver, ['*']);

        $this->patchJson('/api/v1/orders/' . $order->id . '/status', [
            'status' => 'preparing',
        ])->assertNotFound();

        Sanctum::actingAs($driver, ['*']);

        $this->patchJson('/api/v1/orders/' . $order->id . '/status', [
            'status' => 'preparing',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'preparing');
    }

    public function test_manager_can_update_dishes(): void
    {
        $manager = $this->user(Role::Manager);
        $dish = Dish::factory()->create();

        Sanctum::actingAs($manager, ['*']);

        $this->patchJson('/api/v1/dishes/' . $dish->id, [
            'name' => 'Updated Dish',
        ])->assertOk();
    }

    public function test_narrow_token_ability_does_not_grant_write_access(): void
    {
        $customer = $this->user(Role::Customer);

        $token = $customer->createToken(
            'read-only',
            ['orders:read']
        )->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/orders', [])
            ->assertForbidden();

        $this->assertFalse($customer->tokenCan('orders:write'));
    }

    public function test_order_cancellation_hides_foreign_orders_and_explains_wrong_status(): void
    {
        $customer = $this->user(Role::Customer);
        $other = $this->user(Role::Customer);

        $own = $this->orderFor($customer);
        $foreign = $this->orderFor($other);

        Sanctum::actingAs($customer, ['*']);

        $this->postJson('/api/v1/orders/' . $foreign->id . '/cancellation')
            ->assertNotFound();

        $own->update([
            'status' => OrderStatus::Preparing,
        ]);

        $this->postJson('/api/v1/orders/' . $own->id . '/cancellation')
            ->assertForbidden();
    }

    public function test_unauthenticated_order_requests_are_rejected(): void
    {
        $this->getJson('/api/v1/orders')
            ->assertUnauthorized();
    }
}
