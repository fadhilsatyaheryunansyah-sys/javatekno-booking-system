<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status');

        $bookings = Booking::with(['customer', 'schedule.route'])
            ->whereNotNull('booking_code')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(function ($inner) use ($search) {
                $like = '%'.$search.'%';
                $inner->where('booking_code', 'like', $like)
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', $like)->orWhere('whatsapp_number', 'like', $like));
            }))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.bookings.index', ['bookings' => $bookings, 'search' => $search, 'status' => $status]);
    }

    public function show(Booking $booking): View
    {
        $booking->load(['customer', 'schedule.route', 'vehicle', 'pickupPoint', 'seats.seat', 'payments', 'ticket']);

        return view('admin.bookings.show', [
            'booking' => $booking,
            'refunds' => \App\Models\Refund::where('booking_id', $booking->id)->latest('id')->get(),
        ]);
    }
}
