<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\Vehicle;
use App\Services\Booking\PricingService;
use App\Services\Booking\SeatAvailability;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request, PricingService $pricing): View
    {
        $service = in_array($request->query('service'), ['travel', 'bus'], true) ? $request->query('service') : null;

        $vehicles = Vehicle::with(['vehicleType', 'facilities', 'seatLayoutTemplate'])
            ->where('status', 'available')
            ->when($service, fn ($query) => $query->whereHas('vehicleType', fn ($type) => $type->where('service_type', $service)))
            ->orderBy('name')
            ->get();

        return view('customer.catalog', [
            'vehicles' => $vehicles,
            'service' => $service,
            'prices' => $pricing->lowestByVehicleType(),
        ]);
    }

    public function show(Vehicle $vehicle, PricingService $pricing, SeatAvailability $seats): View
    {
        abort_unless($vehicle->status === 'available', 404);
        $vehicle->load(['vehicleType', 'facilities', 'seatLayoutTemplate']);

        $schedules = Schedule::query()
            ->with('route')
            ->whereHas('vehicles', fn ($query) => $query->where('vehicles.id', $vehicle->id))
            ->where('departure_at', '>=', now())
            ->whereIn('status', ['scheduled', 'boarding'])
            ->orderBy('departure_at')
            ->limit(12)
            ->get()
            ->map(fn (Schedule $schedule) => [
                'schedule' => $schedule,
                'price' => $pricing->tariff($schedule->route, $vehicle->vehicle_type_id)?->price_per_seat,
                'available' => $seats->availableCount($schedule, $vehicle),
            ]);

        return view('customer.vehicle', [
            'vehicle' => $vehicle,
            'rows' => $schedules,
            'lowest' => $pricing->lowestByVehicleType()[$vehicle->vehicle_type_id] ?? null,
        ]);
    }
}
