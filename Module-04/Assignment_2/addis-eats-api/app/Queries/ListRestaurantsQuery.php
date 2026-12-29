<?php

namespace App\Queries;

use App\Models\Restaurant;
use App\Support\ApiQuery;
use Illuminate\Http\Request;

final class ListRestaurantsQuery
{
    public function execute(Request $request)
    {
        $query = Restaurant::query()->withCount('dishes')
            ->when($request->filled('area'), fn ($q) => $q->where('area', $request->query('area')))
            ->when($request->query('include') === 'dishes', fn ($q) => $q->with('dishes'));
        return ApiQuery::applySort($query, $request, ['name', 'area', 'created_at'], 'name')
            ->paginate(ApiQuery::perPage($request))->withQueryString();
    }
}
