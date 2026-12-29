<?php

namespace App\Queries;

use App\Models\Dish;

final class ShowDishQuery
{
    public function execute(Dish $dish): Dish
    {
        return $dish->load('restaurant:id,name,phone');
    }
}
