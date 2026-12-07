<?php

namespace VanguardLTE\Http\Controllers\Web\Liteback;

use VanguardLTE\Http\Controllers\Controller;

class StoreController extends Controller
{
    public function index()
    {
        return redirect()->away('https://promex.me/platforms/promex-gaming-suite/');
    }
}
