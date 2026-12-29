<?php

use App\Enum\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('every API response includes a request id', function () {
    $this->getJson('/api/v1/dishes')
        ->assertHeader('X-Request-Id');
});

test('an incoming request id is reused', function () {
    $this->withHeaders([
        'X-Request-Id' => 'abc-123',
    ])
        ->getJson('/api/v1/dishes')
        ->assertHeader('X-Request-Id', 'abc-123');
});

test('the 31st authenticated write is rate limited', function () {
    $user = User::factory()->create([
        'role' => UserRole::Customer,
    ]);

    RateLimiter::clear('user:' . $user->id);

    Sanctum::actingAs($user, ['*']);

    foreach (range(1, 30) as $i) {
        $this->postJson('/api/v1/orders', [])
            ->assertStatus(422);
    }

    $this->postJson('/api/v1/orders', [])
        ->assertStatus(429)
        ->assertJsonPath('error.code', 'rate_limited');
});

test('API errors are returned as JSON without an accept header', function () {
    $this->get('/api/v1/route-that-does-not-exist')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/json');
});

test('API responses include response timing', function () {
    $this->getJson('/api/v1/dishes')
        ->assertHeader('X-Response-Time');
});
