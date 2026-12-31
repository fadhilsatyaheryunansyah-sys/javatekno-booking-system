<?php

namespace App\Services\Payment;

use App\Jobs\SendWhatsAppNotification;
use App\Models\Booking;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Booking\SeatHoldService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Pembayaran yang dikonfirmasi manual oleh admin: tunai dan transfer bank. */
class ManualPaymentService
{
    /** Status pembayaran manual yang masih terbuka (belum lunas dan belum gagal). */
    public const OPEN_STATUSES = ['pending', 'awaiting_verification', 'rejected'];

    public function __construct(private SeatHoldService $holds) {}

    /** @return 'settlement'|'ticket' */
    public function confirm(Payment $payment, User $by): string
    {
        $isTransfer = $payment->method === 'transfer';
        $expected = $isTransfer ? 'awaiting_verification' : 'pending';
        $settlement = $payment->payment_type === 'settlement';

        DB::transaction(function () use ($payment, $by, $expected, $isTransfer, $settlement) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== $expected) {
                throw new RuntimeException($isTransfer
                    ? 'Bukti transfer belum diunggah atau pembayaran ini sudah diproses.'
                    : 'Pembayaran tunai ini sudah diproses.');
            }
            $booking = Booking::with('customer')->whereKey($payment->booking_id)->lockForUpdate()->firstOrFail();

            $payment->update([
                'status' => $payment->payment_type === 'dp' ? 'partially_paid' : 'paid',
                'confirmed_by' => $by->id,
                'confirmed_at' => now(),
                'rejection_reason' => null,
            ]);

            if ($settlement) {
                if ($booking->status !== 'confirmed') {
                    throw new RuntimeException('Booking tidak dalam status terkonfirmasi, pelunasan tidak dapat diterima.');
                }
                $this->completeSettlement($booking, $payment);

                return;
            }

            $this->holds->confirm($booking);
            $this->issueTicket($booking);
        });

        return $settlement ? 'settlement' : 'ticket';
    }

    public function reject(Payment $payment, string $reason): void
    {
        if ($payment->method !== 'transfer' || $payment->status !== 'awaiting_verification') {
            throw new RuntimeException('Hanya bukti transfer yang menunggu verifikasi yang dapat ditolak.');
        }

        $payment->update(['status' => 'rejected', 'rejection_reason' => $reason]);
        $this->notify($payment->booking, 'proof_rejected', 'Bukti pembayaran booking '.$payment->booking->booking_code.' ditolak: '.$reason.'. Silakan unggah bukti yang benar di halaman pembayaran.');
    }

    public function storeProof(Payment $payment, UploadedFile $file): void
    {
        $old = $payment->proof_path;
        $path = $file->storeAs('proofs', $payment->id.'-'.Str::random(20).'.'.$file->extension(), 'local');

        $payment->update([
            'proof_path' => $path,
            'proof_uploaded_at' => now(),
            'rejection_reason' => null,
            'status' => 'awaiting_verification',
        ]);
        if ($old && $old !== $path) {
            Storage::disk('local')->delete($old);
        }

        $booking = $payment->booking()->with('schedule', 'customer')->first();
        if ($booking->status === 'pending_payment') {
            $this->holds->extend($booking, now()->addHours(24));
        }
        $this->notify($booking, 'proof_received', 'Bukti pembayaran booking '.$booking->booking_code.' kami terima dan sedang diverifikasi admin.');
    }

    public function issueTicket(Booking $booking): void
    {
        Ticket::firstOrCreate(
            ['booking_id' => $booking->id],
            ['qr_token' => hash('sha256', Str::uuid()->toString()), 'status' => 'issued', 'issued_at' => now()]
        );
        $this->notify($booking, 'ticket', 'Tiket Javatekno Anda telah diterbitkan. Kode booking: '.$booking->booking_code.'.', 'ticket_javatekno');
    }

    /** Pelunasan diterima: batas DP tidak berlaku lagi dan pelanggan diberi tahu. */
    public function completeSettlement(Booking $booking, Payment $payment): void
    {
        $booking->update(['dp_due_at' => null]);
        $this->notify(
            $booking,
            'settlement',
            'Pelunasan booking '.$booking->booking_code.' sebesar Rp'.number_format($payment->amount, 0, ',', '.').' telah diterima. Perjalanan Anda sudah lunas.',
            'settlement_javatekno'
        );
    }

    private function notify(Booking $booking, string $type, string $body, ?string $template = null): void
    {
        $booking->loadMissing('customer');
        $notification = Notification::create([
            'destination' => $booking->customer->whatsapp_number,
            'type' => $type,
            'template' => $template ?? $type.'_javatekno',
            'body' => $body,
            'status' => 'queued',
        ]);
        SendWhatsAppNotification::dispatch($notification);
    }
}
