<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\SeatHold;
use App\Models\Ticket;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('app:expire-bookings')]
#[Description('Command description')]
class ExpireBookings extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        DB::transaction(function () {
            $expiredBookingIds = Booking::where('status', 'pending_payment')
                ->whereNotNull('payment_expires_at')
                ->where('payment_expires_at', '<=', now())
                ->lockForUpdate()
                ->pluck('id');

            foreach (Payment::whereIn('booking_id', $expiredBookingIds)->where('method', 'transfer')->where('status', 'awaiting_verification')->get() as $awaiting) {
                Refund::create([
                    'booking_id' => $awaiting->booking_id,
                    'payment_id' => $awaiting->id,
                    'amount' => $awaiting->amount,
                    'reason' => 'Booking kedaluwarsa saat bukti transfer menunggu verifikasi: periksa mutasi rekening',
                    'status' => 'pending',
                ]);
            }
            Payment::whereIn('booking_id', $expiredBookingIds)->whereIn('method', ['cash', 'transfer'])->whereIn('status', ['pending', 'awaiting_verification', 'rejected'])->update(['status' => 'failed']);
            SeatHold::whereIn('booking_id', $expiredBookingIds)->delete();
            BookingSeat::whereIn('booking_id', $expiredBookingIds)->delete();
            Booking::whereIn('id', $expiredBookingIds)->update([
                'status' => 'expired',
                'payment_expires_at' => now(),
            ]);

            $overdueBookings = Booking::where('status', 'confirmed')
                ->whereNotNull('dp_due_at')
                ->where('dp_due_at', '<=', now())
                ->whereHas('payments', fn ($query) => $query->where('payment_type', 'dp')->where('status', 'partially_paid'))
                ->whereDoesntHave('payments', fn ($query) => $query->where('payment_type', 'settlement')->where('status', 'paid'))
                ->lockForUpdate()
                ->get();

            foreach ($overdueBookings as $booking) {
                SeatHold::where('booking_id', $booking->id)->delete();
                BookingSeat::where('booking_id', $booking->id)->delete();
                Ticket::where('booking_id', $booking->id)->whereNull('checked_in_at')->update(['status' => 'cancelled']);
                Payment::where('booking_id', $booking->id)->whereIn('method', ['cash', 'transfer'])->whereIn('status', ['pending', 'awaiting_verification', 'rejected'])->update(['status' => 'failed']);

                $booking->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                ]);

                $dpPayment = $booking->payments()
                    ->where('payment_type', 'dp')
                    ->where('status', 'partially_paid')
                    ->latest()
                    ->first();

                if ($dpPayment && $booking->dp_amount) {
                    Refund::create([
                        'booking_id' => $booking->id,
                        'payment_id' => $dpPayment->id,
                        'amount' => $booking->dp_amount,
                        'reason' => 'DP overdue: pembatalan otomatis dan refund 100%',
                        'status' => 'pending',
                    ]);
                }
            }
        });

        return self::SUCCESS;
    }
}
