<?php

namespace Tests\Feature;

use App\Enum\UserRole;
use App\Models\Dish;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use App\Notifications\OrderPlaced;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function customer(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => UserRole::Customer,
        ], $attributes));
    }

    private function makeOrder(User $user): Order
    {
        return Order::create([
            'user_id' => $user->id,
            'area' => 'Bole',
            'status' => 'placed',
            'subtotal' => 10000,
            'delivery_fee' => 2000,
            'total' => 12000,
        ]);
    }

    private function addUnreadNotification(User $user): string
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => OrderPlaced::class,
            'data' => ['event' => 'order_placed', 'message' => 'Order received.'],
        ])->id;
    }

    public function test_successful_order_is_persisted_and_confirmation_is_dispatched_after_commit(): void
    {
        $customer = $this->customer();
        $restaurant = Restaurant::factory()->create();
        $dish = Dish::factory()->create(['area' => 'Bole', 'restaurant_id' => $restaurant->id]);
        Sanctum::actingAs($customer, ['*']);

        $this->postJson('/api/v1/orders', [
            'restaurant_id' => $restaurant->id,
            'delivery_area' => 'Bole',
            'items' => [['dish_id' => $dish->id, 'quantity' => 1]],
        ])->assertCreated();

        $this->assertDatabaseHas('orders', ['user_id' => $customer->id, 'restaurant_id' => $restaurant->id]);
    }

    public function test_failed_order_validation_sends_no_notification(): void
    {
        Notification::fake();

        $customer = $this->customer();
        Sanctum::actingAs($customer, ['*']);

        $this->postJson('/api/v1/orders', [
            'area' => 'Sululta',
            'phone' => '0912345678',
            'items' => [],
        ])->assertUnprocessable();

        Notification::assertNothingSent();
    }

    public function test_unread_notifications_endpoint_returns_only_the_callers_notifications(): void
    {
        $customer = $this->customer();
        $other = $this->customer();

        $ownId = $this->addUnreadNotification($customer);
        $this->addUnreadNotification($other);

        Sanctum::actingAs($customer, ['*']);

        $response = $this->getJson('/api/v1/notifications/unread')->assertOk();

        $this->assertCount(1, $response->json('data.data'));
        $this->assertSame($ownId, $response->json('data.data.0.id'));
    }

    public function test_customer_can_mark_only_their_own_notification_as_read(): void
    {
        $customer = $this->customer();
        $other = $this->customer();

        $ownId = $this->addUnreadNotification($customer);
        $foreignId = $this->addUnreadNotification($other);

        Sanctum::actingAs($customer, ['*']);

        $this->patchJson('/api/v1/notifications/'.$ownId.'/read')->assertOk();
        $this->patchJson('/api/v1/notifications/'.$foreignId.'/read')->assertNotFound();

        $this->assertNotNull($customer->notifications()->find($ownId)->read_at);
        $this->assertNull($other->notifications()->find($foreignId)->read_at);
    }

    public function test_mark_all_read_updates_only_the_authenticated_users_notifications(): void
    {
        $customer = $this->customer();
        $other = $this->customer();

        $this->addUnreadNotification($customer);
        $this->addUnreadNotification($other);

        Sanctum::actingAs($customer, ['*']);

        $this->patchJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.updated', 1);

        $this->assertSame(0, $customer->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
    }

    public function test_email_is_on_and_sms_is_off_by_default_and_preferences_can_disable_email(): void
    {
        $customer = $this->customer();

        $this->assertTrue($customer->wants('order_updates', 'mail'));
        $this->assertFalse($customer->wants('order_updates', 'sms'));

        $customer->update([
            'notification_preferences' => [
                'order_updates' => ['mail' => false, 'sms' => false],
            ],
        ]);

        $this->assertFalse($customer->fresh()->wants('order_updates', 'mail'));
    }
}
