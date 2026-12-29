<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('API responses include the security headers', function () {
    $this->getJson('/api/v1/dishes')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Content-Security-Policy');
});

test('authenticated API responses are not cached', function () {
    $user = User::factory()->create();

    Sanctum::actingAs($user, ['*']);

    $this->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private');
});

test('CORS preflight only permits configured origins', function () {
    config(['cors.allowed_origins' => ['http://localhost:5173']]);

    $this->call('OPTIONS', '/api/v1/dishes', [], [], [], [
        'HTTP_ORIGIN' => 'http://localhost:5173',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization',
    ])->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
});
