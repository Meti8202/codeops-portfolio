<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'manager')->update(['role' => 'admin']);
        DB::table('users')->where('role', 'driver')->update(['role' => 'customer']);

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'restaurant_id')) {
                $table->foreignId('restaurant_id')->nullable()->constrained()->nullOnDelete();
            }
        });

        Schema::table('dishes', function (Blueprint $table) {
            if (! Schema::hasColumn('dishes', 'restaurant_id')) {
                $table->foreignId('restaurant_id')->nullable()->constrained()->nullOnDelete();
            }
        });
        if (Schema::hasTable('restaurants') && Schema::hasColumn('dishes', 'restaurant')) {
            DB::statement('UPDATE dishes SET restaurant_id = (SELECT restaurants.id FROM restaurants WHERE restaurants.name = dishes.restaurant LIMIT 1) WHERE restaurant_id IS NULL');
        }

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'restaurant_id')) {
                $table->foreignId('restaurant_id')->nullable()->constrained()->restrictOnDelete();
            }
            if (! Schema::hasColumn('orders', 'delivery_area')) {
                $table->string('delivery_area')->nullable();
            }
            if (! Schema::hasColumn('orders', 'total_amount')) {
                $table->unsignedInteger('total_amount')->nullable();
            }
        });
        DB::statement('UPDATE orders SET delivery_area = area WHERE delivery_area IS NULL');
        DB::statement('UPDATE orders SET total_amount = total WHERE total_amount IS NULL');
        DB::statement('UPDATE orders SET restaurant_id = (SELECT dishes.restaurant_id FROM order_items JOIN dishes ON dishes.id = order_items.dish_id WHERE order_items.order_id = orders.id LIMIT 1) WHERE restaurant_id IS NULL');

        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'line_total')) {
                $table->unsignedInteger('line_total')->nullable();
            }
        });
        DB::statement('UPDATE order_items SET line_total = quantity * unit_price WHERE line_total IS NULL');
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('line_total'));
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('restaurant_id');
            $table->dropColumn(['delivery_area', 'total_amount']);
        });
        Schema::table('dishes', fn (Blueprint $table) => $table->dropConstrainedForeignId('restaurant_id'));
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('restaurant_id'));
    }
};
