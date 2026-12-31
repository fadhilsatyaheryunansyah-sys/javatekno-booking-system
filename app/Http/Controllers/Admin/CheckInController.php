<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Ticket;
use App\Models\TicketScan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CheckInController extends Controller
{
    /** Tanpa ?code menampilkan pemindai; dengan ?code memeriksa tiket tanpa mengubahnya. */
    public function index(Request $request): View
    {
        $code = trim((string) $request->query('code'));
        $ticket = null;
        $problem = null;

        if ($code !== '') {
            $ticket = $this->find($code);
            $problem = $this->problem($ticket);
            $this->log($request, $ticket, $problem ? 'invalid' : 'valid', $problem ?? 'Tiket valid.');
        }

        return view('admin.check-in', compact('code', 'ticket', 'problem'));
    }

    public function verify(Request $request)
    {
        $validated = $request->validate([
            'qr_token' => ['nullable', 'string', 'size:64'],
            'booking_code' => ['nullable', 'string', 'max:20'],
        ]);
        $code = ($validated['qr_token'] ?? null) ?: ($validated['booking_code'] ?? null);
        if (! $code) {
            return back()->withErrors(['qr_token' => 'QR atau kode booking wajib diisi.']);
        }

        // Baris tiket dikunci agar dua check-in bersamaan tidak sama-sama lolos.
        [$ticket, $problem] = DB::transaction(function () use ($request, $code) {
            $ticket = $this->find($code, lock: true);
            $problem = $this->problem($ticket);

            if (! $problem) {
                $ticket->update(['status' => 'checked_in', 'checked_in_at' => now()]);
                CheckIn::create([
                    'ticket_id' => $ticket->id,
                    'checked_in_at' => now(),
                    'result' => 'valid',
                    'checked_by' => $request->user()->id,
                ]);
            }

            return [$ticket, $problem];
        });

        $this->log($request, $ticket, $problem ? 'invalid' : 'checked_in', $problem ?? 'Check-in berhasil.');

        return $problem
            ? redirect()->route('admin.check-in.index')->withErrors(['qr_token' => $problem])
            : redirect()->route('admin.check-in.index')->with('status', 'Check-in berhasil untuk '.$ticket->booking->booking_code.'.');
    }

    public function history(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date'],
            'result' => ['nullable', 'in:valid,invalid,checked_in'],
        ]);

        $scans = TicketScan::with(['ticket.booking.customer', 'user'])
            ->when($filters['result'] ?? null, fn ($query, $result) => $query->where('result', $result))
            ->when($filters['date'] ?? null, fn ($query, $date) => $query->whereDate('created_at', $date))
            ->when($filters['q'] ?? null, function ($query, $term) {
                $like = '%'.mb_strtolower($term).'%';
                $query->whereHas('ticket.booking', fn ($booking) => $booking
                    ->whereRaw('lower(booking_code) like ?', [$like])
                    ->orWhereHas('customer', fn ($customer) => $customer->whereRaw('lower(name) like ?', [$like])));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.check-in-history', compact('scans', 'filters'));
    }

    private function find(string $code, bool $lock = false): ?Ticket
    {
        $query = Ticket::with(['booking.schedule.route', 'booking.payments', 'booking.customer', 'booking.vehicle', 'booking.seats.seat']);
        if ($lock) {
            $query->lockForUpdate();
        }

        return strlen($code) === 64
            ? $query->where('qr_token', $code)->first()
            : $query->whereHas('booking', fn ($booking) => $booking->where('booking_code', strtoupper($code)))->first();
    }

    private function problem(?Ticket $ticket): ?string
    {
        if (! $ticket) {
            return 'Tiket tidak ditemukan.';
        }
        if ($ticket->checked_in_at) {
            return 'QR ticket sudah digunakan.';
        }
        $booking = $ticket->booking;
        if (in_array($booking->status, ['cancelled', 'expired'], true)) {
            return 'Tiket dibatalkan atau kedaluwarsa.';
        }
        if ($booking->status !== 'confirmed') {
            return 'Booking belum dikonfirmasi.';
        }
        if ($booking->payments->contains('payment_type', 'dp') && $booking->remainingAmount() > 0) {
            return 'Pembayaran belum lunas. Sisa Rp'.number_format($booking->remainingAmount(), 0, ',', '.').'. Minta pelunasan sebelum check-in.';
        }
        if (now()->lt($booking->schedule->departure_at->subMinutes(30))) {
            return 'Check-in belum dibuka.';
        }

        return null;
    }

    private function log(Request $request, ?Ticket $ticket, string $result, string $message): void
    {
        TicketScan::create([
            'ticket_id' => $ticket?->id,
            'user_id' => $request->user()->id,
            'result' => $result,
            'message' => $message,
        ]);
    }
}
