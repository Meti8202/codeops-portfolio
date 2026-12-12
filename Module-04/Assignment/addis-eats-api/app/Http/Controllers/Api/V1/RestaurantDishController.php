<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\IndexDishRequest;
use App\Http\Requests\V1\StoreDishRequest;
use App\Http\Requests\V1\UpdateDishRequest;
use App\Http\Resources\DishResource;
use App\Http\Responses\ApiResponse;
use App\Models\Dish;
use App\Models\Restaurant;

class RestaurantDishController extends Controller
{
    private const SORTABLE = ['name', 'price', 'created_at'];

    private const PER_PAGE_DEFAULT = 15;

    public function index(IndexDishRequest $request, Restaurant $restaurant)
    {
        $validated = $request->validated();

        $sort = $validated['sort'] ?? 'price';
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, self::SORTABLE, true)) {
            $column = 'price';
        }

        $perPage = $validated['per_page'] ?? self::PER_PAGE_DEFAULT;

        $dishes = $restaurant->dishes()
            ->filter($request->filters())
            ->when(
                ! empty($validated['q']),
                fn($query) => $query->where(
                    'name',
                    'like',
                    '%' . $validated['q'] . '%'
                )
            )
            ->orderBy($column, $direction)
            ->paginate($perPage)
            ->withQueryString();

        return DishResource::collection($dishes);
    }

    public function store(StoreDishRequest $request, Restaurant $restaurant)
    {
        $validated = $request->validated();

        $dish = $restaurant->dishes()->create([
            ...$validated,
            'restaurant' => $restaurant->name,
        ]);

        return ApiResponse::created(
            new DishResource($dish),
            route('v1.dishes.show', $dish)
        );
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
