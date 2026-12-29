<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreDishRequest;
use App\Http\Requests\V1\UpdateDishRequest;
use App\Http\Resources\DishResource;
use App\Http\Responses\ApiResponse;
use App\Models\Dish;
use App\Models\Restaurant;
use Illuminate\Http\Request;

class RestaurantDishController extends Controller
{
    private const SORTABLE = ['name', 'price', 'created_at'];

    private const PER_PAGE_DEFAULT = 15;

    private const PER_PAGE_MAX = 100;

    /**
     * List dishes for a restaurant
     *
     * @group Restaurant dishes
     *
     * @urlParam restaurant string required Restaurant slug. Example: addis-kitchen
     *
     * @queryParam area string Filter by delivery area. Example: Bole
     * @queryParam max_price integer Maximum price in santim (inclusive). Example: 25000
     * @queryParam fasting boolean Filter fasting dishes. Example: true
     * @queryParam q string Search dish names. Example: tibs
     * @queryParam sort string Sort by name, price or created_at; prefix - for descending. Example: price
     * @queryParam page integer Page number. Example: 1
     * @queryParam per_page integer Results per page; maximum 100. Example: 15
     *
     * @response 200 {"data":[{"id":1,"name":"Doro Wat","price":25000,"area":"Bole"}],"links":{},"meta":{}}
     */
    public function index(Request $request, Restaurant $restaurant)
    {
        $sort = $request->string('sort', 'price')->toString();
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, self::SORTABLE, true)) {
            $column = 'price';
        }

        $perPage = min(
            $request->integer('per_page', self::PER_PAGE_DEFAULT) ?: self::PER_PAGE_DEFAULT,
            self::PER_PAGE_MAX,
        );

        $dishes = $restaurant->dishes()
            ->inArea($request->query('area'))
            ->under($request->integer('max_price'))
            ->fasting($request->boolean('fasting'))
            ->when(
                $request->filled('q'),
                fn ($q) => $q->where('name', 'like', '%'.$request->query('q').'%')
            )
            ->orderBy($column, $direction)
            ->paginate($perPage)
            ->withQueryString();

        return DishResource::collection($dishes);
    }

    /**
     * Create a dish for a restaurant
     *
     * @group Restaurant dishes
     *
     * @urlParam restaurant string required Restaurant slug. Example: addis-kitchen
     *
     * @bodyParam name string required Dish name. Example: Doro Wat
     * @bodyParam restaurant string required Restaurant name. Example: Addis Kitchen
     * @bodyParam price integer required Price in santim. Example: 25000
     * @bodyParam is_fasting boolean required Whether the dish is fasting-friendly. Example: false
     * @bodyParam area string required Delivery area. Example: Bole
     *
     * @response 201 {"data":{"id":1,"name":"Doro Wat","price":25000,"area":"Bole"}}
     */
    public function store(StoreDishRequest $request, Restaurant $restaurant)
    {
        $this->authorize('create', [Dish::class, $restaurant->id]);

        $validated = $request->validated();
        $dish = $restaurant->dishes()->create([
            ...$validated,
            'restaurant' => $restaurant->name,
            'restaurant_id' => $restaurant->id,
        ]);

        return ApiResponse::created(new DishResource($dish), route('v1.dishes.show', $dish));
    }

    public function update(UpdateDishRequest $request, Dish $dish)
    {
        $dish->update($request->validated());

        return ApiResponse::ok(new DishResource($dish));
    }

    public function show(Dish $dish)
    {
        return ApiResponse::ok(new DishResource($dish));
    }

    public function destroy(Dish $dish)
    {
        $dish->delete();

        return ApiResponse::noContent();
    }
}
