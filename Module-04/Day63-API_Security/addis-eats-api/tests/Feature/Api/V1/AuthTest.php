<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\Auth;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receive_a_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'telebirr_number' => '0912345678',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'telebirr_number',
                    ],
                    'access_token',
                    'expires_in',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'customer@example.com',
        ]);
    }

    public function test_user_can_login_and_receive_a_token(): void
    {
        $user = User::factory()->create([
            'email' => 'customer@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'customer@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'user',
                    'access_token',
                    'expires_in',
                ],
            ]);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'api',
        ]);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'customer@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'customer@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath(
                'error.msg',
                'The given data was invalid.'
            );
    }

    public function test_authenticated_user_can_view_their_profile(): void
    {
        $user = User::factory()->create();

        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonMissingPath('data.user.password');
    }

    public function test_unauthenticated_user_cannot_view_their_profile(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_user_can_refresh_their_token(): void
    {
        $user = User::factory()->create();

        $oldToken = $user->createToken('api')->plainTextToken;

        $response = $this->withToken($oldToken)
            ->postJson('/api/v1/auth/refresh');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'access_token',
                    'expires_in',
                ],
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_sixth_login_attempt_is_rate_limited(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'customer@example.com',
                'password' => 'wrongpassword',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'customer@example.com',
            'password' => 'wrongpassword',
        ])->assertTooManyRequests();
    }

    public function test_registration_cannot_assign_a_privileged_role(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'New Customer',
            'email' => 'newcustomer@example.com',
            'telebirr_number' => '0912345679',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'manager',
        ])->assertCreated();

        $this->assertDatabaseHas('users', [
            'email' => 'newcustomer@example.com',
            'role' => 'customer',
        ]);
    }

    public function test_user_resource_never_exposes_password_or_remember_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.remember_token');
    }

    public function test_refresh_revokes_the_previous_token(): void
    {
        $user = User::factory()->create();

        $oldToken = $user->createToken('api')->plainTextToken;

        $response = $this->withToken($oldToken)
            ->postJson('/api/v1/auth/refresh');

        $response->assertOk();

        $newToken = $response->json('data.access_token');

        $this->assertNotEmpty($newToken);
        $this->assertDatabaseCount('personal_access_tokens', 1);

        // Clear Sanctum's cached guard before making another request.
        Auth::forgetGuards();

        $this->withToken($oldToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        Auth::forgetGuards();

        $this->withToken($newToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk();
    }
}
