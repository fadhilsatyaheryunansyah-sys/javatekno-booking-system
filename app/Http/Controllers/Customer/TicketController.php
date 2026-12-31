<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Support\QrCodeSvg;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function ticket(Booking $booking): View|RedirectResponse
    {
        $booking->load(['customer', 'schedule.route', 'vehicle', 'pickupPoint', 'ticket', 'seats.seat']);

        if ($booking->status !== 'confirmed' || ! $booking->ticket) {
            return redirect()->route('booking.payment', $booking)
                ->withErrors(['ticket' => 'Tiket belum tersedia. Selesaikan pembayaran terlebih dahulu.']);
        }

        return view('booking.ticket', [
            'booking' => $booking,
            'qr' => QrCodeSvg::make($booking->ticket->qr_token),
            'remaining' => $booking->remainingAmount(),
        ]);
    }

    public function invoice(Booking $booking): View|RedirectResponse
    {
        if (! $booking->booking_code) {
            return redirect()->route('booking.payment', $booking)
                ->withErrors(['invoice' => 'Invoice tersedia setelah nomor WhatsApp diverifikasi.']);
        }
        $booking->load(['customer', 'schedule.route', 'vehicle', 'seats.seat', 'payments']);

        return view('booking.invoice', [
            'booking' => $booking,
            'paid' => $booking->paidAmount(),
            'remaining' => $booking->remainingAmount(),
            'payments' => $booking->payments->sortBy('id'),
        ]);
    }
}
