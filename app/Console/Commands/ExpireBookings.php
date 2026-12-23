<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\SeatHold;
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

            SeatHold::whereIn('booking_id', $expiredBookingIds)->delete();
            Booking::whereIn('id', $expiredBookingIds)->update([
                'status' => 'expired',
                'payment_expires_at' => now(),
            ]);
        });

        return self::SUCCESS;
    }
}
