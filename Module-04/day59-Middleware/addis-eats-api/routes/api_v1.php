<?php

use App\Http\Controllers\Api\V1\DishController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\RestaurantController;
use App\Http\Controllers\Api\V1\RestaurantDishController;
use Illuminate\Support\Facades\Route;

Route::apiResource('dishes', DishController::class)
     ->where(['dish' => '[0-9]+'])
     ->middlewareFor(
          ['store', 'update', 'destroy'],
          'throttle:writes'
     );

Route::get('/menu', [MenuController::class, 'index']);

Route::apiResource('orders', OrderController::class)
     ->only(['index', 'store', 'show'])
     ->where(['order' => '[0-9]+'])
     ->middlewareFor('store', 'throttle:writes');

Route::apiResource('restaurants', RestaurantController::class)
     ->parameters(['restaurants' => 'restaurant'])
     ->where(['restaurant' => '[A-Za-z0-9-]+'])
     ->middlewareFor(
          ['store', 'update', 'destroy'],
          'throttle:writes'
     );

Route::apiResource('restaurants.dishes', RestaurantDishController::class)
     ->shallow()
     ->where([
          'restaurant' => '[A-Za-z0-9-]+',
          'dish' => '[0-9]+',
     ])
     ->middlewareFor(
          ['store', 'update', 'destroy'],
          'throttle:writes'
     );
