<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppNotification;
use App\Models\Booking;
use App\Models\Notification;
use App\Services\Booking\CancellationService;
use Illuminate\Http\Request;

class BookingReviewController extends Controller
{
    public function accept(Request $request, Booking $booking)
    {
        // Update bersyarat: hanya pesanan lunas/terkonfirmasi yang belum diputuskan.
        $updated = Booking::whereKey($booking->id)->where('status', 'confirmed')->whereNull('admin_decision')
            ->update(['admin_decision' => 'accepted', 'admin_decided_at' => now()]);
        if (! $updated) {
            return back()->withErrors(['review' => 'Hanya pesanan terkonfirmasi yang belum diputuskan yang dapat diterima.']);
        }
        $this->send($booking, 'accepted', 'Pesanan '.$booking->booking_code.' telah diterima admin Javatekno.');

        return back()->with('status', 'Pesanan diterima.');
    }

    public function reject(Request $request, Booking $booking, CancellationService $cancellation)
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:200']])['reason'];
        if ($booking->admin_decision || ! in_array($booking->status, CancellationService::CANCELLABLE, true)
            || $booking->ticket?->checked_in_at) {
            return back()->withErrors(['review' => 'Pesanan ini tidak dapat ditolak.']);
        }
        $cancellation->cancel($booking, rejection: $reason);
        $booking->forceFill(['admin_decision' => 'rejected', 'admin_decided_at' => now(), 'admin_note' => $reason])->save();

        return back()->with('status', 'Pesanan ditolak. Uang yang sudah masuk dicatat di menu Refund.');
    }

    /** Kirim pesan WhatsApp manual dari detail pesanan. */
    private function send(Booking $booking, string $type, string $body): void
    {
        $notification = Notification::create([
            'destination' => $booking->customer->whatsapp_number,
            'type' => $type,
            'template' => $type.'_javatekno',
            'body' => $body,
            'status' => 'queued',
        ]);
        SendWhatsAppNotification::dispatch($notification);
    }
}
