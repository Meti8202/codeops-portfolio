<?php

namespace App\Domain;

enum Role: string
{
    case Customer = 'customer';
    case Driver = 'driver';
    case Manager = 'manager';
}
