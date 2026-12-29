<?php

namespace App\Queries;

use App\Models\Order;
use App\Support\ApiQuery;
use Illuminate\Http\Request;

final class ListOrdersQuery
{
    public function execute(Request $request)
    {
        return ApiQuery::applySort(Order::query()->visibleTo($request->user())->with('items.dish', 'restaurant'), $request, ['created_at', 'id'], 'created_at')
            ->paginate(ApiQuery::perPage($request))->withQueryString();
    }
}
