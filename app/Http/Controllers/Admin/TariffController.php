<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Route as TravelRoute;
use App\Models\Tariff;
use App\Models\VehicleType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TariffController extends Controller
{
    public function index(): View
    {
        return view('admin.tariffs.index', [
            'tariffs' => Tariff::with(['route', 'vehicleType'])->latest()->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.tariffs.form', [
            'tariff' => null,
            'routes' => TravelRoute::where('active', true)->get(),
            'vehicleTypes' => VehicleType::where('active', true)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'route_id' => ['required', 'exists:routes,id'],
            'vehicle_type_id' => ['required', 'exists:vehicle_types,id'],
            'price_per_seat' => ['required', 'integer', 'min:1'],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
        ]);
        Tariff::create($validated);

        return redirect()->route('admin.tariffs.index')->with('status', 'Tarif berhasil ditambahkan.');
    }

    public function edit(Tariff $tariff): View
    {
        return view('admin.tariffs.form', [
            'tariff' => $tariff,
            'routes' => TravelRoute::where('active', true)->get(),
            'vehicleTypes' => VehicleType::where('active', true)->get(),
        ]);
    }

    public function update(Request $request, Tariff $tariff): RedirectResponse
    {
        $validated = $request->validate([
            'route_id' => ['required', 'exists:routes,id'],
            'vehicle_type_id' => ['required', 'exists:vehicle_types,id'],
            'price_per_seat' => ['required', 'integer', 'min:1'],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
        ]);
        $tariff->update($validated);

        return redirect()->route('admin.tariffs.index')->with('status', 'Tarif berhasil diperbarui.');
    }

    public function destroy(Tariff $tariff): RedirectResponse
    {
        $tariff->delete();

        return redirect()->route('admin.tariffs.index')->with('status', 'Tarif dipindahkan ke Trash.');
    }
}
