<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Domain\MenuService;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function __construct(
        private readonly MenuService $menu,
    ) {}

    public function index(Request $request)
    {
        return $this->menu->affordableIn(
            $request->query('area', 'Bole'),
            (int) $request->query('budget', 100000),
        );
    }
}
