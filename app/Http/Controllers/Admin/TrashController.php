<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Route;
use App\Models\Schedule;
use App\Models\Vehicle;
use Illuminate\View\View;

class TrashController extends Controller
{
    public function index(): View
    {
        return view('admin.trash', [
            'vehicles' => Vehicle::onlyTrashed()->latest()->get(),
            'routes' => Route::onlyTrashed()->latest()->get(),
            'schedules' => Schedule::onlyTrashed()->latest()->get(),
            'bookings' => Booking::onlyTrashed()->latest()->get(),
        ]);
    }
}
