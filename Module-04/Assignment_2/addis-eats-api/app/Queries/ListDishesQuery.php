<?php

namespace App\Queries;

use App\Http\Requests\V1\IndexDishRequest;
use App\Models\Dish;
use App\Support\ApiQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ListDishesQuery
{
    public function execute(IndexDishRequest $request): LengthAwarePaginator
    {
        $filters = $request->filters();
        $query = Dish::query()->with('restaurant:id,name,phone')
            ->inArea($filters['area'] ?? null)
            ->under($filters['max_price'] ?? null)
            ->fasting((bool) ($filters['fasting'] ?? false))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('name', 'like', '%'.$term.'%'));

        return ApiQuery::applySort($query, $request, ['name', 'price', 'created_at'], 'price')
            ->paginate(ApiQuery::perPage($request))->withQueryString();
    }
}
