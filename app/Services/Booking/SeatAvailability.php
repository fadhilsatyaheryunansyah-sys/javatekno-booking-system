<?php

namespace App\Services\Booking;

use App\Models\BookingSeat;
use App\Models\Schedule;
use App\Models\SeatHold;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

class SeatAvailability
{
    /** @return int[] ID kursi yang sudah dipesan atau sedang ditahan pada jadwal + kendaraan ini. */
    public function takenSeatIds(Schedule $schedule, Vehicle $vehicle): array
    {
        $pivotId = DB::table('schedule_vehicles')
            ->where('schedule_id', $schedule->id)
            ->where('vehicle_id', $vehicle->id)
            ->value('id');
        if (! $pivotId) {
            return [];
        }

        $sold = BookingSeat::where('schedule_vehicle_id', $pivotId)->whereIn('status', ['held', 'booked'])->pluck('seat_id');
        $held = SeatHold::where('schedule_vehicle_id', $pivotId)->where('expires_at', '>', now())->pluck('seat_id');

        return $sold->merge($held)->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /** Kursi yang sudah lunas/terkonfirmasi; sisanya yang terisi hanya ditahan. */
    public function bookedSeatIds(Schedule $schedule, Vehicle $vehicle): array
    {
        $pivotId = DB::table('schedule_vehicles')
            ->where('schedule_id', $schedule->id)
            ->where('vehicle_id', $vehicle->id)
            ->value('id');

        return $pivotId
            ? BookingSeat::where('schedule_vehicle_id', $pivotId)->where('status', 'booked')->pluck('seat_id')->map(fn ($id) => (int) $id)->all()
            : [];
    }

    public function totalSeats(Vehicle $vehicle): int
    {
        $template = $vehicle->seatLayoutTemplate;

        return $template ? $template->seats()->where('active', true)->count() : (int) $vehicle->capacity;
    }

    public function availableCount(Schedule $schedule, Vehicle $vehicle): int
    {
        return max(0, $this->totalSeats($vehicle) - count($this->takenSeatIds($schedule, $vehicle)));
    }
}
