<?php

namespace App\Actions\Dishes;

use App\Models\Dish;
use Illuminate\Support\Facades\DB;

final class DeleteDishAction
{
    public function execute(Dish $dish): void
    {
        DB::transaction(fn () => $dish->delete());
    }
}
