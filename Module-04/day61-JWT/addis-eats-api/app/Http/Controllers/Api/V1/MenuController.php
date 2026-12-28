<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\MenuService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function __construct(
        private readonly MenuService $menu,
    ) {}

    /**
     * Get the affordable menu
     *
     * @group Menu
     *
     * @queryParam area string Delivery area. Example: Bole
     * @queryParam budget integer Maximum budget in santim. Example: 100000
     *
     * @response 200 {"data":[]}
     */
    public function index(Request $request)
    {
        return $this->menu->affordableIn(
            $request->query('area', 'Bole'),
            (int) $request->query('budget', 100000),
        );
    }
}
