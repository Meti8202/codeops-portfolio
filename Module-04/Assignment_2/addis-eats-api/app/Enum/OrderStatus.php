<?php

declare(strict_types=1);

namespace App\Enum;

enum OrderStatus: string
{
    case Placed = 'placed';
    case Preparing = 'preparing';
    case OnTheWay = 'on_the_way';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Placed => $next === self::Preparing,
            self::Preparing => $next === self::OnTheWay,
            self::OnTheWay => $next === self::Delivered,
            self::Delivered, self::Cancelled => false,
        };
    }
}
