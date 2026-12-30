<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusUnit;
use App\Models\LandingRoute;
use App\Models\Package;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        return view('admin.dashboard', [
            'activeTripsCount' => LandingRoute::where('is_active', true)->where('day', '>=', today())->count(),
            'activePackagesCount' => Package::where('status', '!=', Package::STATUS_ENTREGADO)->count(),
        ]);
    }
}
