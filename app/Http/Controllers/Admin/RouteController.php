<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Route as TravelRoute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RouteController extends Controller
{
    public function index(): View
    {
        return view('admin.routes.index', ['routes' => TravelRoute::latest()->paginate(20)]);
    }

    public function create(): View
    {
        return view('admin.routes.form', ['route' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'origin' => ['required', 'string', 'max:120'],
            'destination' => ['required', 'string', 'max:120'],
            'service_type' => ['required', 'in:travel,bus'],
            'distance_km' => ['nullable', 'integer', 'min:0'],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:1'],
            'active' => ['nullable', 'boolean'],
        ]);
        $validated['active'] = $request->boolean('active');
        TravelRoute::create($validated);

        return redirect()->route('admin.routes.index')->with('status', 'Rute berhasil ditambahkan.');
    }

    public function edit(TravelRoute $route): View
    {
        return view('admin.routes.form', ['route' => $route]);
    }

    public function update(Request $request, TravelRoute $route): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'origin' => ['required', 'string', 'max:120'],
            'destination' => ['required', 'string', 'max:120'],
            'service_type' => ['required', 'in:travel,bus'],
            'distance_km' => ['nullable', 'integer', 'min:0'],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:1'],
            'active' => ['nullable', 'boolean'],
        ]);
        $validated['active'] = $request->boolean('active');
        $route->update($validated);

        return redirect()->route('admin.routes.index')->with('status', 'Rute berhasil diperbarui.');
    }

    public function destroy(TravelRoute $route): RedirectResponse
    {
        if ($route->schedules()->exists()) {
            return back()->withErrors(['route' => 'Rute tidak dapat dihapus karena masih digunakan oleh jadwal.']);
        }
        $route->delete();

        return redirect()->route('admin.routes.index')->with('status', 'Rute dipindahkan ke Trash.');
    }
}
