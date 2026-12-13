<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dishes', function (Blueprint $table) {
            $table->foreignId('restaurant_id')
                ->nullable()
                ->constrained()
                ->cascadeOnDelete();
        });

        $restaurants = DB::table('restaurants')
            ->pluck('id', 'name');

        DB::table('dishes')
            ->select('id', 'restaurant')
            ->orderBy('id')
            ->chunk(100, function ($dishes) use ($restaurants) {
                foreach ($dishes as $dish) {
                    $restaurantId = $restaurants[$dish->restaurant] ?? null;

                    if ($restaurantId === null) {
                        throw new RuntimeException(
                            "No restaurant found for dish: {$dish->restaurant}"
                        );
                    }

                    DB::table('dishes')
                        ->where('id', $dish->id)
                        ->update(['restaurant_id' => $restaurantId]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('dishes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('restaurant_id');
        });
    }
};
