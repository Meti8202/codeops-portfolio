<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DishController;
use App\Http\Controllers\Api\V1\DishImageController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\OrderStatusController;
use App\Http\Controllers\Api\V1\RestaurantController;
use App\Http\Controllers\Api\V1\RestaurantDishController;
use Illuminate\Support\Facades\Route;

// Authentication: public registration and login
Route::middleware('throttle:auth')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
});

// Public dish read endpoints
Route::apiResource('dishes', DishController::class)
    ->only(['index', 'show'])
    ->where(['dish' => '[0-9]+'])
    ->middlewareFor(['index', 'show'], 'throttle:reads');

// Public menu
Route::get('/menu', [MenuController::class, 'index'])
    ->middleware('throttle:reads');

// Public restaurant read endpoints
Route::apiResource('restaurants', RestaurantController::class)
    ->parameters(['restaurants' => 'restaurant'])
    ->only(['index', 'show'])
    ->where(['restaurant' => '[A-Za-z0-9-]+'])
    ->middlewareFor(['index', 'show'], 'throttle:reads');

// Public nested restaurant dish listing
Route::apiResource('restaurants.dishes', RestaurantDishController::class)
    ->only(['index'])
    ->where([
        'restaurant' => '[A-Za-z0-9-]+',
        'dish' => '[0-9]+',
    ])
    ->middlewareFor('index', 'throttle:reads');

// Protected endpoints
Route::middleware('auth:sanctum')->group(function () {

    // In-app notifications, always scoped to the authenticated user.
    Route::get('/notifications/unread', [NotificationController::class, 'unread'])
        ->middleware('throttle:reads')
        ->name('notifications.unread');

    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->whereUuid('notification')
        ->middleware('throttle:writes')
        ->name('notifications.read');

    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->middleware('throttle:writes')
        ->name('notifications.read-all');

    // Current authenticated user
    Route::get('/auth/me', [AuthController::class, 'me'])
        ->middleware('throttle:reads')
        ->name('me');

    // Token refresh and logout
    Route::post('/auth/refresh', [AuthController::class, 'refresh'])
        ->middleware('throttle:auth');

    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Dish write endpoints
    Route::apiResource('dishes', DishController::class)
        ->only(['store', 'update', 'destroy'])
        ->where(['dish' => '[0-9]+'])
        ->middlewareFor(
            ['store', 'update', 'destroy'],
            'throttle:writes'
        );

    // Dish image sub-resource: manager-only through DishPolicy::update.
    Route::post('/dishes/{dish}/image', [DishImageController::class, 'store'])
        ->whereNumber('dish')
        ->middleware('throttle:uploads')
        ->name('dishes.image.store');

    Route::delete('/dishes/{dish}/image', [DishImageController::class, 'destroy'])
        ->whereNumber('dish')
        ->middleware('throttle:writes')
        ->name('dishes.image.destroy');

    // Orders: all endpoints require authentication
    Route::apiResource('orders', OrderController::class)
        ->only(['index', 'store', 'show', 'update'])
        ->where(['order' => '[0-9]+'])
        ->middlewareFor(['index', 'show'], 'throttle:reads')
        ->middlewareFor(
            ['store', 'update'],
            ['throttle:writes', 'abilities:orders:write']
        );

    // Update order status
    Route::patch('/orders/{order}/status', OrderStatusController::class)
        ->whereNumber('order')
        ->middleware([
            'throttle:writes',
            'abilities:orders:status',
        ])
        ->name('orders.status');

    // Cancel an order
    Route::post('/orders/{order}/cancellation', [
        OrderController::class,
        'cancel',
    ])
        ->whereNumber('order')
        ->middleware([
            'throttle:writes',
            'abilities:orders:cancel',
        ])
        ->name('orders.cancel');

    // Restaurant write endpoints
    Route::apiResource('restaurants', RestaurantController::class)
        ->parameters(['restaurants' => 'restaurant'])
        ->only(['store', 'update', 'destroy'])
        ->where(['restaurant' => '[A-Za-z0-9-]+'])
        ->middlewareFor(
            ['store', 'update', 'destroy'],
            'throttle:writes'
        );

    // Nested restaurant dish creation
    Route::apiResource('restaurants.dishes', RestaurantDishController::class)
        ->only(['store'])
        ->where([
            'restaurant' => '[A-Za-z0-9-]+',
            'dish' => '[0-9]+',
        ])
        ->middlewareFor('store', 'throttle:writes');
});
