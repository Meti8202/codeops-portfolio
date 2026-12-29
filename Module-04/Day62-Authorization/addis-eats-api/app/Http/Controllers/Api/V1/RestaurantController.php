<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreRestaurantRequest;
use App\Http\Requests\V1\UpdateRestaurantRequest;
use App\Http\Resources\RestaurantResource;
use App\Http\Responses\ApiResponse;
use App\Models\Restaurant;
use Illuminate\Http\Request;

class RestaurantController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Restaurant::class, 'restaurant', ['except' => ['index', 'show']]);
    }

    private const SORTABLE = ['name', 'area', 'created_at'];

    private const PER_PAGE_DEFAULT = 15;

    private const PER_PAGE_MAX = 100;

    private function sortColumn(Request $request): string
    {
        $sort = $request->string('sort', 'name')->toString();
        $column = ltrim($sort, '-');

        return in_array($column, self::SORTABLE, true) ? $column : 'name';
    }

    private function sortDirection(Request $request): string
    {
        return str_starts_with(
            $request->string('sort', 'name')->toString(),
            '-'
        ) ? 'desc' : 'asc';
    }

    /**
     * List restaurants
     *
     * @group Restaurants
     *
     * @queryParam area string Filter by delivery area. Example: Bole
     * @queryParam include string Set to dishes to include each restaurant's dishes. Example: dishes
     * @queryParam sort string Sort by name, area or created_at; prefix - for descending. Example: name
     * @queryParam page integer Page number. Example: 1
     * @queryParam per_page integer Results per page; maximum 100. Example: 15
     *
     * @response 200 {"data":[{"id":1,"name":"Addis Kitchen","slug":"addis-kitchen","area":"Bole","dishes_count":3}],"links":{},"meta":{}}
     */
    public function index(Request $request)
    {
        $perPage = min(
            $request->integer('per_page', self::PER_PAGE_DEFAULT) ?: self::PER_PAGE_DEFAULT,
            self::PER_PAGE_MAX,
        );

        $restaurants = Restaurant::query()
            ->withCount('dishes')
            ->when(
                $request->filled('area'),
                fn ($q) => $q->where('area', $request->query('area'))
            )
            ->when(
                $request->query('include') === 'dishes',
                fn ($q) => $q->with('dishes')
            )
            ->orderBy(
                $this->sortColumn($request),
                $this->sortDirection($request)
            )
            ->paginate($perPage)
            ->withQueryString();

        return RestaurantResource::collection($restaurants);
    }

    /**
     * Show a restaurant
     *
     * @group Restaurants
     *
     * @urlParam restaurant string required Restaurant slug. Example: addis-kitchen
     *
     * @queryParam include string Set to dishes to include the restaurant's dishes. Example: dishes
     *
     * @response 200 {"data":{"id":1,"name":"Addis Kitchen","slug":"addis-kitchen","area":"Bole","dishes_count":3}}
     * @response 404 {"error":{"code":"not_found","message":"The requested resource does not exist.","meta":{}}}
     */
    public function show(Request $request, Restaurant $restaurant)
    {
        $restaurant->loadCount('dishes');

        if ($request->query('include') === 'dishes') {
            $restaurant->load('dishes');
        }

        return ApiResponse::ok(new RestaurantResource($restaurant));
    }

    /**
     * Create a restaurant
     *
     * @group Restaurants
     *
     * @bodyParam name string required Restaurant name. Example: Addis Kitchen
     * @bodyParam slug string required Unique URL slug. Example: addis-kitchen
     * @bodyParam area string required Delivery area. Example: Bole
     * @bodyParam phone string Restaurant phone number. Example: 0911223344
     *
     * @response 201 {"data":{"id":1,"name":"Addis Kitchen","slug":"addis-kitchen","area":"Bole"}}
     * @response 422 {"error":{"code":"validation_failed","message":"The given data was invalid.","meta":{}}}
     */
    public function store(StoreRestaurantRequest $request)
    {
        $restaurant = Restaurant::create($request->validated());
        $restaurant->loadCount('dishes');

        return ApiResponse::created(new RestaurantResource($restaurant), route('v1.restaurants.show', $restaurant));
    }

    /**
     * Update a restaurant
     *
     * @group Restaurants
     *
     * @urlParam restaurant string required Restaurant slug. Example: addis-kitchen
     *
     * @bodyParam name string Restaurant name. Example: Addis Kitchen
     * @bodyParam slug string Unique URL slug. Example: addis-kitchen
     * @bodyParam area string Delivery area. Example: Bole
     * @bodyParam phone string Restaurant phone number. Example: 0911223344
     *
     * @response 200 {"data":{"id":1,"name":"Addis Kitchen","slug":"addis-kitchen","area":"Bole"}}
     */
    public function update(UpdateRestaurantRequest $request, Restaurant $restaurant)
    {
        $restaurant->update($request->validated());
        $restaurant->loadCount('dishes');

        return ApiResponse::ok(new RestaurantResource($restaurant));
    }

    /**
     * Delete a restaurant
     *
     * @group Restaurants
     *
     * @urlParam restaurant string required Restaurant slug. Example: addis-kitchen
     *
     * @response 204
     */
    public function destroy(Restaurant $restaurant)
    {
        $restaurant->delete();

        return ApiResponse::noContent();
    }
}
