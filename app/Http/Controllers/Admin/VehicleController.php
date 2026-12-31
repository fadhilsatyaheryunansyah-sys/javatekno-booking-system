<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\SeatLayoutTemplate;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
            'facilities' => Facility::orderBy('name')->get(),
            'selectedFacilities' => [],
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
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'facility_ids' => ['nullable', 'array'],
            'facility_ids.*' => ['integer', 'exists:facilities,id'],
            'new_facilities' => ['nullable', 'string', 'max:300'],
        ]);
        $vehicle = Vehicle::create($this->attributes($request, $validated));
        $this->syncFacilities($vehicle, $validated);

        return redirect()->route('admin.vehicles.index')->with('status', 'Kendaraan berhasil ditambahkan.');
    }

    public function edit(Vehicle $vehicle): View
    {
        return view('admin.vehicles.form', [
            'vehicle' => $vehicle,
            'vehicleTypes' => VehicleType::where('active', true)->get(),
            'layouts' => SeatLayoutTemplate::get(),
            'facilities' => Facility::orderBy('name')->get(),
            'selectedFacilities' => $vehicle->facilities()->pluck('facilities.id')->all(),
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
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'facility_ids' => ['nullable', 'array'],
            'facility_ids.*' => ['integer', 'exists:facilities,id'],
            'new_facilities' => ['nullable', 'string', 'max:300'],
        ]);
        $vehicle->update($this->attributes($request, $validated, $vehicle));
        $this->syncFacilities($vehicle, $validated);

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

    /** Atribut kendaraan saja; foto baru menggantikan foto lama. */
    private function attributes(Request $request, array $validated, ?Vehicle $vehicle = null): array
    {
        $attributes = collect($validated)->except(['photo', 'facility_ids', 'new_facilities'])->all();

        if ($request->hasFile('photo')) {
            $attributes['photo_path'] = $request->file('photo')->storeAs(
                'vehicles',
                \Illuminate\Support\Str::random(24).'.'.$request->file('photo')->extension(),
                'public'
            );
            if ($vehicle?->photo_path) {
                Storage::disk('public')->delete($vehicle->photo_path);
            }
        }

        return $attributes;
    }

    private function syncFacilities(Vehicle $vehicle, array $validated): void
    {
        $ids = $validated['facility_ids'] ?? [];
        foreach (array_filter(array_map('trim', explode(',', (string) ($validated['new_facilities'] ?? '')))) as $name) {
            $ids[] = Facility::firstOrCreate(['name' => mb_substr($name, 0, 80)])->id;
        }
        $vehicle->facilities()->sync(array_unique($ids));
    }
}
