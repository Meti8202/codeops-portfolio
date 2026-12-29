<?php

namespace App\Actions\Dishes;

use App\Models\Dish;
use Illuminate\Support\Facades\DB;

final class UpdateDishAction
{
    public function execute(Dish $dish, array $data): Dish
    {
        return DB::transaction(function () use ($dish, $data) {
            $dish->update($data);
            return $dish->refresh()->load('restaurant');
        });
    }
}
