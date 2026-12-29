<?php

namespace App\Actions\Restaurants;

use App\Models\Restaurant;
use Illuminate\Support\Facades\DB;

final class UpdateRestaurantAction
{
    public function execute(Restaurant $restaurant, array $data): Restaurant
    {
        return DB::transaction(function () use ($restaurant, $data) {
            $restaurant->update($data);
            return $restaurant->refresh()->loadCount('dishes');
        });
    }
}
