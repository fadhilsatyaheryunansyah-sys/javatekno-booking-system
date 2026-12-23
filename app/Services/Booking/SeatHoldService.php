<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\SeatHold;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SeatHoldService
{
    public function hold(Booking $booking, array $seatIds): Booking
    {
        $seatIds = array_values(array_unique(array_map('intval', $seatIds)));

        if ($seatIds === []) {
            throw new RuntimeException('Pilih minimal satu kursi.');
        }

        return DB::transaction(function () use ($booking, $seatIds) {
            SeatHold::where('expires_at', '<=', now())->delete();

            $booking->refresh();
            if ($booking->status !== 'draft') {
                throw new RuntimeException('Booking tidak dapat ditahan lagi.');
            }

            $vehicle = $booking->vehicle()->firstOrFail();
            $validSeatIds = DB::table('seats')
                ->join('seat_layout_templates', 'seat_layout_templates.id', '=', 'seats.seat_layout_template_id')
                ->join('vehicles', 'vehicles.seat_layout_template_id', '=', 'seat_layout_templates.id')
                ->where('vehicles.id', $vehicle->id)
                ->whereIn('seats.id', $seatIds)
                ->where('seats.active', true)
                ->lockForUpdate()
                ->pluck('seats.id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (count($validSeatIds) !== count($seatIds)) {
                throw new RuntimeException('Satu atau lebih kursi tidak tersedia pada kendaraan terpilih.');
            }

            $occupied = SeatHold::where('schedule_id', $booking->schedule_id)
                ->whereIn('seat_id', $seatIds)
                ->where('expires_at', '>', now())
                ->exists();

            $sold = BookingSeat::where('schedule_id', $booking->schedule_id)
                ->whereIn('seat_id', $seatIds)
                ->where('status', 'booked')
                ->exists();

            if ($occupied || $sold) {
                throw new RuntimeException('Kursi pilihan sudah tidak tersedia. Silakan pilih kursi lain.');
            }

            $expiresAt = CarbonImmutable::now()->addHour();
            foreach ($seatIds as $seatId) {
                SeatHold::create([
                    'booking_id' => $booking->id,
                    'schedule_id' => $booking->schedule_id,
                    'seat_id' => $seatId,
                    'expires_at' => $expiresAt,
                ]);
            }

            $booking->update([
                'booking_code' => $this->generateBookingCode(),
                'status' => 'pending_payment',
                'payment_expires_at' => $expiresAt,
            ]);

            return $booking->fresh(['holds', 'customer', 'schedule', 'vehicle']);
        });
    }

    public function confirm(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $booking->refresh();

            if ($booking->status !== 'pending_payment') {
                throw new RuntimeException('Booking tidak menunggu konfirmasi pembayaran.');
            }

            $holds = SeatHold::where('booking_id', $booking->id)
                ->lockForUpdate()
                ->get();

            if ($holds->isEmpty() || $holds->contains(fn (SeatHold $hold) => $hold->expires_at->isPast())) {
                throw new RuntimeException('Waktu penahanan kursi telah habis.');
            }

            foreach ($holds as $hold) {
                BookingSeat::create([
                    'booking_id' => $booking->id,
                    'schedule_id' => $booking->schedule_id,
                    'seat_id' => $hold->seat_id,
                    'status' => 'booked',
                ]);
            }

            SeatHold::where('booking_id', $booking->id)->delete();
            $booking->update(['status' => 'confirmed']);
        });
    }

    private function generateBookingCode(): string
    {
        $year = now()->format('Y');
        do {
            $count = Booking::withTrashed()
                ->whereYear('created_at', $year)
                ->count();
            $code = sprintf('JVK-%s-%04d', $year, $count + 1001);
        } while (Booking::withTrashed()->where('booking_code', $code)->exists());

        return $code;
    }
}
