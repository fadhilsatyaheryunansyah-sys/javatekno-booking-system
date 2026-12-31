<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\VehicleImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class VehicleImageController extends Controller
{
    public function store(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $request->validate([
            'images' => ['required', 'array', 'max:10'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $order = (int) $vehicle->images()->max('sort_order');
        foreach ($request->file('images') as $file) {
            $vehicle->images()->create(['path' => $file->store('vehicles', 'public'), 'sort_order' => ++$order]);
        }

        return back()->with('status', 'Foto galeri ditambahkan.');
    }

    /** Tukar dengan foto utama: foto utama lama pindah ke galeri. */
    public function primary(Vehicle $vehicle, VehicleImage $image): RedirectResponse
    {
        DB::transaction(function () use ($vehicle, $image) {
            $old = $vehicle->photo_path;
            $vehicle->update(['photo_path' => $image->path]);
            $old ? $image->update(['path' => $old]) : $image->delete();
        });

        return back()->with('status', 'Foto utama diganti.');
    }

    public function move(Request $request, Vehicle $vehicle, VehicleImage $image): RedirectResponse
    {
        $step = $request->validate(['direction' => ['required', 'in:up,down']])['direction'] === 'up' ? -1 : 1;
        $ids = $vehicle->images()->pluck('id')->all();
        $from = array_search($image->id, $ids, true);
        $to = $from + $step;

        if (isset($ids[$to])) {
            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
            foreach ($ids as $order => $id) {
                VehicleImage::whereKey($id)->update(['sort_order' => $order + 1]);
            }
        }

        return back();
    }

    public function destroy(Vehicle $vehicle, VehicleImage $image): RedirectResponse
    {
        $image->delete();
        Storage::disk('public')->delete($image->path);

        return back()->with('status', 'Foto dihapus.');
    }
}
