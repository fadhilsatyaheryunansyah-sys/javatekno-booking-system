<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Route as TravelRoute;
use App\Models\Schedule;
use App\Services\Booking\PricingService;
use App\Services\Booking\SeatAvailability;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $routes = TravelRoute::query()->where('active', true)->orderBy('name')->get();

        $schedules = collect();
        if ($request->filled(['date', 'route_id'])) {
            $schedules = Schedule::query()
                ->with(['route', 'vehicles.vehicleType', 'vehicles.seatLayoutTemplate', 'vehicles.facilities'])
                ->where('route_id', $request->integer('route_id'))
                ->whereDate('departure_at', $request->string('date'))
                ->whereIn('status', ['scheduled', 'boarding'])
                ->orderBy('departure_at')
                ->get();
        }

        return view('customer.search', [
            'routes' => $routes,
            'schedules' => $schedules,
            'seats' => app(SeatAvailability::class),
            'pricing' => app(PricingService::class),
        ]);
    }
}
