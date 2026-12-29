<?php

namespace Database\Seeders;

use App\Enum\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'customer1@example.com'],
            [
                'name' => 'Abebe Customer',
                'telebirr_number' => '0911111111',
                'password' => 'password',
                'role' => UserRole::Customer,
            ]
        );

        User::updateOrCreate(
            ['email' => 'customer2@example.com'],
            [
                'name' => 'Almaz Customer',
                'telebirr_number' => '0922222222',
                'password' => 'password',
                'role' => UserRole::Customer,
            ]
        );

        User::updateOrCreate(
            ['email' => 'customer3@example.com'],
            [
                'name' => 'Kebede Customer',
                'telebirr_number' => '0933333333',
                'password' => 'password',
                'role' => UserRole::Customer,
            ]
        );

        User::updateOrCreate(
            ['email' => 'driver@example.com'],
            [
                'name' => 'Addis Eats Driver',
                'telebirr_number' => '0955555555',
                'password' => 'password',
                'role' => UserRole::RestaurantOwner,
                'restaurant_id' => \App\Models\Restaurant::query()->value('id'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'manager@example.com'],
            [
                'name' => 'Restaurant Manager',
                'telebirr_number' => '0944444444',
                'password' => 'password',
                'role' => UserRole::Admin,
            ]
        );
    }
}
