<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingLookupController extends Controller
{
    public function show(): View
    {
        return view('booking.lookup');
    }

    public function find(Request $request)
    {
        $validated = $request->validate([
            'booking_code' => ['required', 'string', 'max:30'],
            'whatsapp_number' => ['required', 'string', 'max:30'],
        ]);

        $booking = Booking::with('customer')
            ->where('booking_code', strtoupper(trim($validated['booking_code'])))
            ->first();

        if (! $booking || $this->normalize($booking->customer->whatsapp_number) !== $this->normalize($validated['whatsapp_number'])) {
            return back()->withInput()->withErrors(['lookup' => 'Booking tidak ditemukan atau nomor WhatsApp tidak cocok.']);
        }

        session()->push('owned_bookings', $booking->id);

        return redirect()->route('booking.payment', $booking);
    }

    private function normalize(string $number): string
    {
        $digits = preg_replace('/\D+/', '', $number);

        return str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;
    }
}
