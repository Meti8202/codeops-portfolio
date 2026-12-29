<?php

namespace Tests\Feature\Api\V1;

use App\Enum\UserRole;
use App\Models\Dish;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dish_reads_are_public_and_writes_require_authentication(): void
    {
        $this->getJson('/api/v1/dishes')->assertOk();
        $this->postJson('/api/v1/dishes', [])->assertUnauthorized();
    }

    public function test_registration_cannot_self_assign_admin_role(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test Customer', 'email' => 'customer@example.com',
            'telebirr_number' => '0912345678',
            'password' => 'Password123!', 'password_confirmation' => 'Password123!',
            'role' => 'admin',
        ]);
        $response->assertCreated();
        $this->assertDatabaseHas('users', ['email' => 'customer@example.com', 'role' => UserRole::Customer->value]);
    }

    public function test_admin_can_create_update_and_delete_dishes(): void
    {
        $restaurant = Restaurant::factory()->create();
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::Admin]), ['*']);

        $created = $this->postJson('/api/v1/dishes', [
            'name' => 'Assignment Dish', 'restaurant' => $restaurant->name,
            'restaurant_id' => $restaurant->id, 'price' => 2500,
            'is_fasting' => false, 'area' => 'Bole',
        ])->assertCreated();
        $id = $created->json('data.id');

        $this->patchJson('/api/v1/dishes/'.$id, ['name' => 'Updated Assignment Dish'])->assertOk();
        $this->deleteJson('/api/v1/dishes/'.$id)->assertNoContent();
    }

    public function test_customer_cannot_modify_a_dish(): void
    {
        $restaurant = Restaurant::factory()->create();
        $dish = Dish::factory()->create(['restaurant_id' => $restaurant->id]);
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::Customer]));
        $this->patchJson('/api/v1/dishes/'.$dish->id, ['name' => 'Changed'])->assertForbidden();
    }

    public function test_restaurant_owner_cannot_modify_another_restaurants_dish(): void
    {
        $first = Restaurant::factory()->create();
        $second = Restaurant::factory()->create();
        $dish = Dish::factory()->create(['restaurant_id' => $second->id]);
        $owner = User::factory()->create(['role' => UserRole::RestaurantOwner, 'restaurant_id' => $first->id]);
        Sanctum::actingAs($owner);
        $this->patchJson('/api/v1/dishes/'.$dish->id, ['name' => 'Changed'])->assertForbidden();
    }

    public function test_restaurant_owner_can_update_own_restaurant_dish(): void
    {
        $restaurant = Restaurant::factory()->create();
        $dish = Dish::factory()->create(['restaurant_id' => $restaurant->id]);
        $owner = User::factory()->create(['role' => UserRole::RestaurantOwner, 'restaurant_id' => $restaurant->id]);
        Sanctum::actingAs($owner);
        $this->patchJson('/api/v1/dishes/'.$dish->id, ['name' => 'Updated dish'])->assertOk();
    }
}
