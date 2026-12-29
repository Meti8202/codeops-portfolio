<?php

namespace App\Enum;

enum UserRole: string
{
    case Customer = 'customer';
    case RestaurantOwner = 'restaurant_owner';
    case Admin = 'admin';
}
