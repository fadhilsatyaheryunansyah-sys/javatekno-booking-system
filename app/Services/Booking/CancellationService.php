<?php

namespace App\Services\Booking;

use App\Jobs\SendWhatsAppNotification;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\SeatHold;
use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CancellationService
{
    public const CANCELLABLE = ['draft', 'pending_payment', 'confirmed'];

    public function penaltyRate(): float
    {
        return (float) config('javatekno.cancel_penalty', 0.30);
    }

    /** Batas akhir pembatalan: dua jam sebelum keberangkatan. */
    public function deadline(Booking $booking): CarbonImmutable
    {
        return CarbonImmutable::instance($booking->schedule->departure_at)->subHours(2);
    }

    public function canCancel(Booking $booking): bool
    {
        return in_array($booking->status, self::CANCELLABLE, true) && $this->deadline($booking)->gt(now());
    }

    /** @return array{paid:int,penalty:int,refund:int} */
    public function quote(Booking $booking): array
    {
        $paid = $booking->paidAmount();
        $penalty = $paid > 0 ? min($paid, (int) round($booking->total_amount * $this->penaltyRate())) : 0;

        return ['paid' => $paid, 'penalty' => $penalty, 'refund' => max(0, $paid - $penalty)];
    }

    /** @return array{paid:int,penalty:int,refund:int} */
    public function cancel(Booking $booking, ?string $rejection = null): array
    {
        return DB::transaction(function () use ($booking, $rejection) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if (! in_array($booking->status, self::CANCELLABLE, true)) {
                throw new RuntimeException('Booking dengan status ini tidak dapat dibatalkan.');
            }

            $quote = $this->quote($booking);
            if ($rejection !== null) {
                // Ditolak admin: uang dikembalikan penuh, tanpa potongan.
                $quote = ['paid' => $quote['paid'], 'penalty' => 0, 'refund' => $quote['paid']];
            }

            SeatHold::where('booking_id', $booking->id)->delete();
            BookingSeat::where('booking_id', $booking->id)->delete();
            Ticket::where('booking_id', $booking->id)->whereNull('checked_in_at')->update(['status' => 'cancelled']);
            // Bukti transfer yang belum diverifikasi: uang mungkin sudah masuk, catat untuk diperiksa admin.
            foreach ($booking->payments()->where('method', 'transfer')->where('status', 'awaiting_verification')->get() as $awaiting) {
                Refund::create([
                    'booking_id' => $booking->id,
                    'payment_id' => $awaiting->id,
                    'amount' => $awaiting->amount,
                    'reason' => 'Booking dibatalkan saat bukti transfer menunggu verifikasi: periksa mutasi rekening',
                    'status' => 'pending',
                ]);
            }
            $booking->payments()->whereIn('method', ['cash', 'transfer'])->whereIn('status', ['pending', 'awaiting_verification', 'rejected'])->update(['status' => 'failed']);
            $booking->update(['status' => 'cancelled', 'cancelled_at' => now(), 'dp_due_at' => null]);

            if ($quote['refund'] > 0) {
                Refund::create([
                    'booking_id' => $booking->id,
                    'payment_id' => $booking->payments()->whereIn('status', ['paid', 'partially_paid'])->latest('id')->value('id'),
                    'amount' => $quote['refund'],
                    'reason' => $rejection !== null ? 'Ditolak admin: '.$rejection : 'Pembatalan pelanggan: potongan '.round($this->penaltyRate() * 100).'% dari total',
                    'status' => 'pending',
                ]);
            }

            if ($booking->booking_code) {
                $body = 'Booking '.$booking->booking_code.($rejection !== null ? ' ditolak admin: '.$rejection.'.' : ' telah dibatalkan.');
                if ($quote['refund'] > 0) {
                    $body .= ' Refund Rp'.number_format($quote['refund'], 0, ',', '.').' akan diproses.';
                } elseif ($quote['paid'] > 0) {
                    $body .= ' Pembayaran yang sudah masuk tidak dapat dikembalikan sesuai kebijakan.';
                }
                $notification = Notification::create([
                    'destination' => $booking->customer->whatsapp_number,
                    'type' => 'cancellation',
                    'template' => 'cancellation_javatekno',
                    'body' => $body,
                    'status' => 'queued',
                ]);
                SendWhatsAppNotification::dispatch($notification);
            }

            return $quote;
        });
    }
}
