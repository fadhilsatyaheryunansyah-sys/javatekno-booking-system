<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Route as TravelRoute;
use App\Models\Schedule;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(): View
    {
        return view('admin.schedules.index', [
            'schedules' => Schedule::with(['route', 'vehicles'])->latest('departure_at')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.schedules.form', [
            'schedule' => null,
            'routes' => TravelRoute::where('active', true)->get(),
            'vehicles' => Vehicle::where('status', 'available')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'route_id' => ['required', 'exists:routes,id'],
            'departure_at' => ['required', 'date'],
            'arrival_estimate_at' => ['nullable', 'date', 'after:departure_at'],
            'estimated_duration_minutes' => ['required', 'integer', 'min:1'],
            'vehicle_ids' => ['required', 'array', 'min:1'],
            'vehicle_ids.*' => ['required', 'exists:vehicles,id'],
            'status' => ['required', 'in:scheduled,boarding,departed,delayed,completed,cancelled'],
        ]);

        if ($this->hasVehicleConflict($validated['departure_at'], $validated['estimated_duration_minutes'], $validated['vehicle_ids'])) {
            return back()->withInput()->withErrors(['vehicle_ids' => 'Benturan jadwal kendaraan dengan buffer operasional satu jam.']);
        }

        $schedule = Schedule::create([
            'route_id' => $validated['route_id'],
            'departure_at' => $validated['departure_at'],
            'arrival_estimate_at' => $validated['arrival_estimate_at'] ?? null,
            'estimated_duration_minutes' => $validated['estimated_duration_minutes'],
            'status' => $validated['status'],
        ]);
        $schedule->vehicles()->sync(
            collect($validated['vehicle_ids'])->mapWithKeys(fn ($id) => [$id => ['allocation_status' => 'allocated']])->all()
        );

        return redirect()->route('admin.schedules.index')->with('status', 'Jadwal berhasil ditambahkan.');
    }

    public function edit(Schedule $schedule): View
    {
        return view('admin.schedules.form', [
            'schedule' => $schedule,
            'routes' => TravelRoute::where('active', true)->get(),
            'vehicles' => Vehicle::where('status', 'available')->get(),
        ]);
    }

    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        if ($schedule->bookings()->whereIn('status', ['pending_payment', 'confirmed'])->exists()) {
            return back()->withErrors(['schedule' => 'Jadwal dengan booking aktif tidak dapat dihapus atau dialokasikan ulang.']);
        }

        $validated = $request->validate([
            'route_id' => ['required', 'exists:routes,id'],
            'departure_at' => ['required', 'date'],
            'arrival_estimate_at' => ['nullable', 'date', 'after:departure_at'],
            'estimated_duration_minutes' => ['required', 'integer', 'min:1'],
            'vehicle_ids' => ['required', 'array', 'min:1'],
            'vehicle_ids.*' => ['required', 'exists:vehicles,id'],
            'status' => ['required', 'in:scheduled,boarding,departed,delayed,completed,cancelled'],
        ]);

        if ($this->hasVehicleConflict($validated['departure_at'], $validated['estimated_duration_minutes'], $validated['vehicle_ids'], $schedule->id)) {
            return back()->withInput()->withErrors(['vehicle_ids' => 'Benturan jadwal kendaraan dengan buffer operasional satu jam.']);
        }

        $schedule->update([
            'route_id' => $validated['route_id'],
            'departure_at' => $validated['departure_at'],
            'arrival_estimate_at' => $validated['arrival_estimate_at'] ?? null,
            'estimated_duration_minutes' => $validated['estimated_duration_minutes'],
            'status' => $validated['status'],
        ]);
        $schedule->vehicles()->sync(
            collect($validated['vehicle_ids'])->mapWithKeys(fn ($id) => [$id => ['allocation_status' => 'allocated']])->all()
        );

        return redirect()->route('admin.schedules.index')->with('status', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        if ($schedule->bookings()->whereIn('status', ['pending_payment', 'confirmed'])->exists()) {
            return back()->withErrors(['schedule' => 'Jadwal yang memiliki booking aktif tidak dapat dihapus.']);
        }
        $schedule->delete();

        return redirect()->route('admin.schedules.index')->with('status', 'Jadwal dipindahkan ke Trash.');
    }

    private function hasVehicleConflict(string $departureAt, int $duration, array $vehicleIds, ?int $exceptScheduleId = null): bool
    {
        $departure = CarbonImmutable::parse($departureAt);
        $arrival = $departure->addMinutes($duration)->addHour();

        if (\App\Models\Rental::whereIn('vehicle_id', $vehicleIds)->blocking($departure, $arrival)->exists()) {
            return true;
        }

        $query = DB::table('schedule_vehicles')
            ->join('schedules', 'schedules.id', '=', 'schedule_vehicles.schedule_id')
            ->whereIn('schedule_vehicles.vehicle_id', $vehicleIds)
            ->whereNull('schedules.deleted_at')
            ->whereIn('schedules.status', ['scheduled', 'boarding', 'departed', 'delayed']);

        if ($exceptScheduleId) {
            $query->where('schedules.id', '!=', $exceptScheduleId);
        }

        return $query->get()->contains(function ($other) use ($departure, $arrival) {
            $otherDeparture = CarbonImmutable::parse($other->departure_at);
            $otherArrival = $otherDeparture->addMinutes($other->estimated_duration_minutes)->addHour();

            return $departure->lt($otherArrival) && $arrival->gt($otherDeparture);
        });
    }
}
