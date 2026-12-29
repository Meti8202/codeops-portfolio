<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Restaurants\CreateRestaurantAction;
use App\Actions\Restaurants\DeleteRestaurantAction;
use App\Actions\Restaurants\UpdateRestaurantAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreRestaurantRequest;
use App\Http\Requests\V1\UpdateRestaurantRequest;
use App\Http\Resources\RestaurantResource;
use App\Http\Responses\ApiResponse;
use App\Models\Restaurant;
use App\Queries\ListRestaurantsQuery;
use App\Queries\ShowRestaurantQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RestaurantController extends Controller
{
    public function index(Request $request, ListRestaurantsQuery $query) { return RestaurantResource::collection($query->execute($request)); }
    public function show(Request $request, Restaurant $restaurant, ShowRestaurantQuery $query): JsonResponse { return ApiResponse::ok(new RestaurantResource($query->execute($restaurant, $request))); }
    public function store(StoreRestaurantRequest $request, CreateRestaurantAction $action): JsonResponse
    {
        Gate::authorize('create', Restaurant::class);
        $restaurant = $action->execute($request->validated());
        return ApiResponse::created(new RestaurantResource($restaurant), route('v1.restaurants.show', $restaurant));
    }
    public function update(UpdateRestaurantRequest $request, Restaurant $restaurant, UpdateRestaurantAction $action): JsonResponse
    {
        Gate::authorize('update', $restaurant);
        return ApiResponse::ok(new RestaurantResource($action->execute($restaurant, $request->validated())));
    }
    public function destroy(Restaurant $restaurant, DeleteRestaurantAction $action): JsonResponse
    {
        Gate::authorize('delete', $restaurant);
        $action->execute($restaurant);
        return ApiResponse::noContent();
    }
}
