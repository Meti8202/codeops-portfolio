<?php

namespace App\Actions\Restaurants;

use App\Models\Restaurant;
use Illuminate\Support\Facades\DB;

final class DeleteRestaurantAction
{
    public function execute(Restaurant $restaurant): void
    {
        DB::transaction(fn () => $restaurant->delete());
    }
}
