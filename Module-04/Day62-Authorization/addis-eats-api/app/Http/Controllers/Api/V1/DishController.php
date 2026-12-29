<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreDishRequest;
use App\Http\Requests\V1\UpdateDishRequest;
use App\Http\Resources\DishResource;
use App\Http\Responses\ApiResponse;
use App\Models\Dish;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DishController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Dish::class, 'dish', ['except' => ['index', 'show']]);
    }

    private const SORTABLE = ['name', 'price', 'created_at'];

    private const PER_PAGE_DEFAULT = 15;

    private const PER_PAGE_MAX = 100;

    /**
     * List dishes
     *
     * @group Dishes
     *
     * @queryParam area string Filter by configured delivery area. Example: Bole
     * @queryParam max_price integer Maximum price in santim (inclusive). Example: 25000
     * @queryParam fasting boolean Filter fasting dishes. Example: true
     * @queryParam q string Search dish names. Example: tibs
     * @queryParam sort string Sort by name, price or created_at; prefix - for descending. Example: -price
     * @queryParam page integer Page number. Example: 1
     * @queryParam per_page integer Results per page; maximum 100. Example: 15
     *
     * @response 200 {"data":[{"id":1,"name":"Doro Wat","price":25000,"area":"Bole"}],"links":{},"meta":{}}
     */
    public function index(Request $request)
    {
        $sort = $request->string('sort', 'price')->toString();

        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

        $column = ltrim($sort, '-');

        if (! in_array($column, self::SORTABLE, true)) {
            $column = 'price';
        }

        $perPage = min(
            $request->integer('per_page', self::PER_PAGE_DEFAULT)
                ?: self::PER_PAGE_DEFAULT,
            self::PER_PAGE_MAX,
        );

        $dishes = Dish::query()
            ->inArea($request->query('area'))
            ->under($request->integer('max_price'))
            ->fasting($request->boolean('fasting'))
            ->when(
                $request->filled('q'),
                fn ($q) => $q->where(
                    'name',
                    'like',
                    '%'.$request->query('q').'%'
                )
            )
            ->orderBy($column, $direction)
            ->paginate($perPage)
            ->withQueryString();

        return DishResource::collection($dishes);
    }

    /**
     * Create a dish
     *
     * @group Dishes
     *
     * @bodyParam name string required Dish name. Example: Doro Wat
     * @bodyParam restaurant string required Restaurant name. Example: Addis Kitchen
     * @bodyParam price integer required Price in santim. Example: 25000
     * @bodyParam is_fasting boolean required Whether the dish is fasting-friendly. Example: false
     * @bodyParam area string required Configured delivery area. Example: Bole
     *
     * @response 201 {"data":{"id":1,"name":"Doro Wat","price":25000,"area":"Bole"}}
     * @response 422 {"error":{"code":"validation_failed","message":"The given data was invalid.","meta":{}}}
     */
    public function store(StoreDishRequest $request)
    {
        $dish = Dish::create($request->validated());

        return ApiResponse::created(
            new DishResource($dish),
            route('v1.dishes.show', $dish)
        );
    }

    /**
     * Update a dish
     *
     * @group Dishes
     *
     * @urlParam dish integer required Dish ID. Example: 1
     *
     * @bodyParam name string Dish name. Example: Doro Wat
     * @bodyParam restaurant string Restaurant name. Example: Addis Kitchen
     * @bodyParam price integer Price in santim. Example: 25000
     * @bodyParam is_fasting boolean Whether the dish is fasting-friendly. Example: false
     * @bodyParam area string Configured delivery area. Example: Bole
     *
     * @response 200 {"data":{"id":1,"name":"Doro Wat","price":25000,"area":"Bole"}}
     * @response 404 {"error":{"code":"not_found","message":"The requested resource does not exist.","meta":{}}}
     */
    public function update(UpdateDishRequest $request, Dish $dish)
    {
        $dish->update($request->validated());

        Log::channel('api')->notice('dish.updated', [
            'dish_id' => $dish->id,
        ]);

        return ApiResponse::ok(new DishResource($dish));
    }

    /**
     * Show a dish
     *
     * @group Dishes
     *
     * @urlParam dish integer required Dish ID. Example: 1
     *
     * @response 200 {"data":{"id":1,"name":"Doro Wat","price":25000,"area":"Bole"}}
     */
    public function show(Dish $dish)
    {
        return ApiResponse::ok(new DishResource($dish));
    }

    /**
     * Delete a dish
     *
     * @group Dishes
     *
     * @urlParam dish integer required Dish ID. Example: 1
     *
     * @response 204
     * @response 404 {"error":{"code":"not_found","message":"The requested resource does not exist.","meta":{}}}
     */
    public function destroy(Dish $dish)
    {
        $dish->delete();

        return ApiResponse::noContent();
    }
}
