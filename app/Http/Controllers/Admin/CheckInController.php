<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckInController extends Controller
{
    public function index(): View
    {
        return view('admin.check-in');
    }

    public function verify(Request $request)
    {
        $validated = $request->validate([
            'qr_token' => ['nullable', 'string', 'size:64'],
            'booking_code' => ['nullable', 'string', 'max:20'],
        ]);
        if (empty($validated['qr_token'] ?? null) && empty($validated['booking_code'] ?? null)) {
            return back()->withErrors(['qr_token' => 'QR atau kode booking wajib diisi.']);
        }

        $ticketQuery = Ticket::with(['booking.schedule', 'booking.payments']);
        $qrToken = $validated['qr_token'] ?? null;
        $bookingCode = $validated['booking_code'] ?? null;
        $ticket = $qrToken
            ? $ticketQuery->where('qr_token', $qrToken)->first()
            : $ticketQuery->whereHas('booking', fn ($query) => $query->where('booking_code', $bookingCode))->first();

        if (! $ticket) {
            return back()->withErrors(['qr_token' => 'QR ticket tidak dikenali.']);
        }
        if ($ticket->checked_in_at) {
            return back()->withErrors(['qr_token' => 'QR ticket sudah digunakan.']);
        }
        if ($ticket->booking->status !== 'confirmed') {
            return back()->withErrors(['qr_token' => 'Booking belum dikonfirmasi.']);
        }

        if ($ticket->booking->payments->contains('payment_type', 'dp') && $ticket->booking->remainingAmount() > 0) {
            return back()->withErrors(['qr_token' => 'Pembayaran belum lunas. Sisa Rp'.number_format($ticket->booking->remainingAmount(), 0, ',', '.').'. Minta pelunasan sebelum check-in.']);
        }

        $departure = $ticket->booking->schedule->departure_at;
        if (now()->lt($departure->subMinutes(30))) {
            return back()->withErrors(['qr_token' => 'Check-in belum dibuka.']);
        }

        $ticket->update(['status' => 'checked_in', 'checked_in_at' => now()]);
        CheckIn::create([
            'ticket_id' => $ticket->id,
            'checked_in_at' => now(),
            'result' => 'valid',
            'checked_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Check-in berhasil untuk '.$ticket->booking->booking_code.'.');
    }
}
