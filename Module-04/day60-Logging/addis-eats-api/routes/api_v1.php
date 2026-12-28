<?php

use App\Http\Controllers\Api\V1\DishController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\RestaurantController;
use App\Http\Controllers\Api\V1\RestaurantDishController;
use Illuminate\Support\Facades\Route;

// Individual dish endpoints
Route::apiResource('dishes', DishController::class)
     ->where(['dish' => '[0-9]+'])
     ->middlewareFor(
          ['store', 'update', 'destroy'],
          'throttle:writes'
     );

// Menu
Route::get('/menu', [MenuController::class, 'index']);

// Orders
Route::apiResource('orders', OrderController::class)
     ->only(['index', 'store', 'show'])
     ->where(['order' => '[0-9]+'])
     ->middlewareFor('store', 'throttle:writes');

// Restaurants
Route::apiResource('restaurants', RestaurantController::class)
     ->parameters(['restaurants' => 'restaurant'])
     ->where(['restaurant' => '[A-Za-z0-9-]+'])
     ->middlewareFor(
          ['store', 'update', 'destroy'],
          'throttle:writes'
     );

// Nested restaurant dish listing and creation
Route::apiResource('restaurants.dishes', RestaurantDishController::class)
     ->only(['index', 'store'])
     ->middlewareFor('store', 'throttle:writes')
     ->where([
          'restaurant' => '[A-Za-z0-9-]+',
          'dish' => '[0-9]+',
     ]);
