<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Seat;
use App\Models\SeatLayoutTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SeatLayoutController extends Controller
{
    public function index(): View
    {
        return view('admin.seat-layouts', ['layouts' => SeatLayoutTemplate::with('seats')->latest('id')->get()]);
    }

    /** Selalu membuat denah baru, agar kursi pada booking lama tidak berubah. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'configuration' => ['required', 'regex:/^[1-3](-[1-3]){1,2}$/'],
            'capacity' => ['required', 'integer', 'min:1', 'max:60'],
            'toilet' => ['nullable', 'boolean'],
        ]);
        $perRow = array_sum(explode('-', $data['configuration']));

        DB::transaction(function () use ($data, $perRow) {
            $layout = SeatLayoutTemplate::create([
                'name' => $data['name'],
                'capacity' => $data['capacity'],
                'layout_definition' => [
                    'config' => $data['configuration'],
                    'columns' => $perRow,
                    'rows' => (int) ceil($data['capacity'] / $perRow),
                    'toilet' => (bool) ($data['toilet'] ?? false),
                ],
            ]);
            for ($index = 0; $index < $data['capacity']; $index++) {
                $row = intdiv($index, $perRow) + 1;
                $column = $index % $perRow + 1;
                $layout->seats()->create([
                    'seat_code' => $row.chr(64 + $column),
                    'row' => $row,
                    'column' => $column,
                    'position' => 'regular',
                    'active' => true,
                ]);
            }
        });

        return back()->with('status', 'Denah dibuat. Pilih denah ini di form kendaraan.');
    }

    public function toggle(Seat $seat): RedirectResponse
    {
        $seat->update(['active' => ! $seat->active]);

        return back()->with('status', 'Kursi '.$seat->seat_code.($seat->active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }
}
