<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SeatLayoutTemplate;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(): View
    {
        return view('admin.vehicles.index', [
            'vehicles' => Vehicle::with(['vehicleType', 'seatLayoutTemplate'])->latest()->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.vehicles.form', [
            'vehicle' => null,
            'vehicleTypes' => VehicleType::where('active', true)->get(),
            'layouts' => SeatLayoutTemplate::get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_type_id' => ['required', 'exists:vehicle_types,id'],
            'seat_layout_template_id' => ['nullable', 'exists:seat_layout_templates,id'],
            'registration_number' => ['required', 'string', 'max:30', 'unique:vehicles,registration_number'],
            'name' => ['required', 'string', 'max:120'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'status' => ['required', 'in:available,maintenance,inactive'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        Vehicle::create($validated);

        return redirect()->route('admin.vehicles.index')->with('status', 'Kendaraan berhasil ditambahkan.');
    }

    public function edit(Vehicle $vehicle): View
    {
        return view('admin.vehicles.form', [
            'vehicle' => $vehicle,
            'vehicleTypes' => VehicleType::where('active', true)->get(),
            'layouts' => SeatLayoutTemplate::get(),
        ]);
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_type_id' => ['required', 'exists:vehicle_types,id'],
            'seat_layout_template_id' => ['nullable', 'exists:seat_layout_templates,id'],
            'registration_number' => ['required', 'string', 'max:30', 'unique:vehicles,registration_number,'.$vehicle->id],
            'name' => ['required', 'string', 'max:120'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'status' => ['required', 'in:available,maintenance,inactive'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        $vehicle->update($validated);

        return redirect()->route('admin.vehicles.index')->with('status', 'Kendaraan berhasil diperbarui.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        if ($vehicle->schedules()->exists()) {
            return back()->withErrors(['vehicle' => 'Kendaraan tidak dapat dihapus karena masih terkait dengan jadwal.']);
        }
        $vehicle->delete();

        return redirect()->route('admin.vehicles.index')->with('status', 'Kendaraan dipindahkan ke Trash.');
    }
}
