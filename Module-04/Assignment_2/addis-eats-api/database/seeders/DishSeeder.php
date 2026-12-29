<?php

namespace Database\Seeders;

use App\Models\Dish;
use App\Models\Restaurant;
use Illuminate\Database\Seeder;

class DishSeeder extends Seeder
{
    public function run(): void
    {
        Dish::factory()->count(40)->make()->each(function (Dish $dish): void {
            $restaurant = Restaurant::query()->inRandomOrder()->first();
            if ($restaurant) {
                $dish->restaurant_id = $restaurant->id;
                $dish->restaurant = $restaurant->name;
                $dish->save();
            }
        });
    }
}
