<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TripController extends Controller
{
    public function index(): View
    {
        return view('admin.trips', [
            'trips' => Trip::with(['schedule.route', 'vehicle'])->latest()->paginate(20),
        ]);
    }

    public function update(Request $request, Schedule $schedule)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:scheduled,boarding,departed,delayed,completed,cancelled'],
            'estimated_departure_at' => ['nullable', 'date'],
            'delay_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $trip = Trip::firstOrCreate(
            ['schedule_id' => $schedule->id],
            ['vehicle_id' => $schedule->vehicles()->value('vehicles.id')]
        );
        $trip->update([
            'status' => $validated['status'],
            'estimated_departure_at' => $validated['estimated_departure_at'] ?? null,
            'delay_reason' => $validated['delay_reason'] ?? null,
            'actual_departure_at' => $validated['status'] === 'departed' ? now() : $trip->actual_departure_at,
            'actual_arrival_at' => $validated['status'] === 'completed' ? now() : $trip->actual_arrival_at,
        ]);
        $schedule->update(['status' => $validated['status']]);

        return back()->with('status', 'Status perjalanan diperbarui.');
    }
}
