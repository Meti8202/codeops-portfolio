<?php

namespace App\Queries;

use App\Models\Restaurant;
use Illuminate\Http\Request;

final class ShowRestaurantQuery
{
    public function execute(Restaurant $restaurant, Request $request): Restaurant
    {
        $restaurant->loadCount('dishes');
        if ($request->query('include') === 'dishes') $restaurant->load('dishes');
        return $restaurant;
    }
}
