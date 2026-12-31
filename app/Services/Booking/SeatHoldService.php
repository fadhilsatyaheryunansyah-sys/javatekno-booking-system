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

            $pivot = DB::table('schedule_vehicles')
                ->where('schedule_id', $booking->schedule_id)
                ->where('vehicle_id', $booking->vehicle_id)
                ->first();
            $scheduleVehicleId = $pivot?->id;

            if (! $scheduleVehicleId) {
                throw new RuntimeException('Alokasi kendaraan pada jadwal tidak ditemukan.');
            }

            $occupied = SeatHold::where('schedule_vehicle_id', $scheduleVehicleId)
                ->whereIn('seat_id', $seatIds)
                ->where('expires_at', '>', now())
                ->exists();

            $sold = BookingSeat::where('schedule_vehicle_id', $scheduleVehicleId)
                ->whereIn('seat_id', $seatIds)
                ->whereIn('status', ['held', 'booked'])
                ->exists();

            if ($occupied || $sold) {
                throw new RuntimeException('Kursi pilihan sudah tidak tersedia. Silakan pilih kursi lain.');
            }

            $holdLimit = CarbonImmutable::now()->addHour();
            $departure = $booking->schedule->departure_at;
            $expiresAt = $holdLimit->lt($departure) ? $holdLimit : CarbonImmutable::instance($departure);
            foreach ($seatIds as $seatId) {
                SeatHold::create([
                    'booking_id' => $booking->id,
                    'schedule_id' => $booking->schedule_id,
                    'schedule_vehicle_id' => $scheduleVehicleId,
                    'seat_id' => $seatId,
                    'expires_at' => $expiresAt,
                ]);
                BookingSeat::create([
                    'booking_id' => $booking->id,
                    'schedule_id' => $booking->schedule_id,
                    'schedule_vehicle_id' => $scheduleVehicleId,
                    'seat_id' => $seatId,
                    'status' => 'held',
                    'expires_at' => $expiresAt,
                ]);
            }

            $booking->update([
                'booking_code' => $this->generateBookingCode(),
                'schedule_vehicle_id' => $scheduleVehicleId,
                'status' => 'pending_payment',
                'payment_expires_at' => $expiresAt,
            ]);

            return $booking->fresh(['holds', 'customer', 'schedule', 'vehicle']);
        });
    }

    /** Perpanjang masa tahan kursi (tidak pernah memperpendek, dan tidak melewati jam berangkat). */
    public function extend(Booking $booking, \Carbon\CarbonInterface $until): void
    {
        DB::transaction(function () use ($booking, $until) {
            $departure = CarbonImmutable::instance($booking->schedule->departure_at);
            $until = CarbonImmutable::instance($until);
            if ($until->gt($departure)) {
                $until = $departure;
            }
            if ($until->lte(now())) {
                return;
            }

            SeatHold::where('booking_id', $booking->id)->where('expires_at', '<', $until)->update(['expires_at' => $until]);
            BookingSeat::where('booking_id', $booking->id)->where('status', 'held')->where('expires_at', '<', $until)->update(['expires_at' => $until]);
            if ($booking->status === 'pending_payment' && $booking->payment_expires_at?->lt($until)) {
                $booking->update(['payment_expires_at' => $until]);
            }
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
                BookingSeat::where('booking_id', $booking->id)
                    ->where('seat_id', $hold->seat_id)
                    ->update([
                        'status' => 'booked',
                        'expires_at' => null,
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
