<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Dishes\CreateDishAction;
use App\Actions\Dishes\DeleteDishAction;
use App\Actions\Dishes\UpdateDishAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\IndexDishRequest;
use App\Http\Requests\V1\StoreDishRequest;
use App\Http\Requests\V1\UpdateDishRequest;
use App\Http\Resources\DishResource;
use App\Http\Responses\ApiResponse;
use App\Models\Dish;
use App\Queries\ListDishesQuery;
use App\Queries\ShowDishQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Response;

class DishController extends Controller
{
    public function index(IndexDishRequest $request, ListDishesQuery $query)
    {
        return DishResource::collection($query->execute($request));
    }

    public function store(StoreDishRequest $request, CreateDishAction $action): JsonResponse
    {
        Gate::authorize('create', [Dish::class, $request->integer('restaurant_id')]);
        $dish = $action->execute($request->validated());
        return ApiResponse::created(new DishResource($dish), route('v1.dishes.show', $dish));
    }

    public function show(Dish $dish, ShowDishQuery $query): JsonResponse
    {
        return ApiResponse::ok(new DishResource($query->execute($dish)));
    }

    public function update(UpdateDishRequest $request, Dish $dish, UpdateDishAction $action): JsonResponse
    {
        Gate::authorize('update', $dish);
        return ApiResponse::ok(new DishResource($action->execute($dish, $request->validated())));
    }

    public function destroy(Dish $dish, DeleteDishAction $action): Response
    {
        Gate::authorize('delete', $dish);
        $action->execute($dish);

        return ApiResponse::noContent();
    }
}
