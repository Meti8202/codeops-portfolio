<?php

namespace App\Actions\Dishes;

use App\Models\Dish;
use Illuminate\Support\Facades\DB;

final class CreateDishAction
{
    public function execute(array $data): Dish
    {
        return DB::transaction(fn () => Dish::query()->create($data)->load('restaurant'));
    }
}
