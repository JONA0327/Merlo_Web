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

    public function viajes(): View
    {
        // Housekeeping, not part of rendering this page: if it can't write (read-only
        // DB, transient error) it is logged and the screen still loads. The daily
        // trips:prune-expired command keeps it strict.
        rescue(fn () => LandingRoute::pruneExpired());

        return view('admin.viajes', [
            'routes' => LandingRoute::query()
                ->with(['prices'])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(),
            'busUnits' => BusUnit::where('is_active', true)
                ->withCount(['seats as bookable_seats_count' => fn ($query) => $query->bookable()])
                ->orderBy('name')
                ->get(),
            // Active destinations for the from/to <select> on the create
            // form. The edit form (admin.viajes-edit) passes its own list
            // through AdminLandingRouteController@edit, but it shares the
            // same <select> markup so both stay in lockstep.
            'destinations' => \App\Models\Destination::query()->active()->orderBy('name')->get(),
            // Boarding message already written on a recurring trip, by destination:
            // a dated trip to the same place reuses it instead of asking again.
            'recurringLegends' => LandingRoute::recurringLegendsByDestination(),
        ]);
    }
}
