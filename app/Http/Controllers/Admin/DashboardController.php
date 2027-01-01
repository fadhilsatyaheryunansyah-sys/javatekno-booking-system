<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Vehicle;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'bookingCount' => Booking::count(),
            'activeBookings' => Booking::whereIn('status', ['pending_payment', 'confirmed'])->count(),
            'cancelledBookings' => Booking::where('status', 'cancelled')->count(),
            'departureCount' => Schedule::whereIn('status', ['scheduled', 'boarding', 'departed'])->count(),
            'vehicleCount' => Vehicle::count(),
            'paymentTotal' => Payment::where('status', 'paid')->sum('amount') + \App\Models\Rental::revenue()->sum('total'),
            'rentalCount' => \App\Models\Rental::count(),
            'rentalActive' => \App\Models\Rental::whereIn('status', ['confirmed', 'ongoing'])->count(),
            'rentalRevenue' => \App\Models\Rental::revenue()->sum('total'),
            'failedNotifications' => Notification::where('status', 'failed')->count(),
            'auditLogs' => AuditLog::latest()->limit(10)->get(),
        ]);
    }
}
