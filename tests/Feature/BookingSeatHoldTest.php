<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Route;
use App\Models\Schedule;
use App\Models\Seat;
use App\Models\SeatLayoutTemplate;
use App\Models\Vehicle;
use App\Models\VehicleType;
use App\Services\Booking\SeatHoldService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class BookingSeatHoldTest extends TestCase
{
    use RefreshDatabase;

    private function createBookingData(): array
    {
        $layout = SeatLayoutTemplate::create([
            'name' => 'Layout-1',
            'capacity' => 1,
            'layout_definition' => ['rows' => 1],
        ]);
        $seat = Seat::create([
            'seat_layout_template_id' => $layout->id,
            'seat_code' => 'A1',
            'row' => 1,
            'column' => 1,
            'active' => true,
        ]);
        $type = VehicleType::create([
            'name' => 'Travel 1',
            'service_type' => 'travel',
            'active' => true,
        ]);
        $vehicle = Vehicle::create([
            'vehicle_type_id' => $type->id,
            'seat_layout_template_id' => $layout->id,
            'registration_number' => 'D 1001 JV',
            'name' => 'Javatekno 1',
            'capacity' => 1,
            'status' => 'available',
        ]);
        $route = Route::create([
            'name' => 'Bandung - Jakarta',
            'origin' => 'Bandung',
            'destination' => 'Jakarta',
            'service_type' => 'travel',
            'estimated_duration_minutes' => 180,
            'active' => true,
        ]);
        $schedule = Schedule::create([
            'route_id' => $route->id,
            'departure_at' => now()->addDay(),
            'estimated_duration_minutes' => 180,
            'status' => 'scheduled',
        ]);
        DB::table('schedule_vehicles')->insert([
            'schedule_id' => $schedule->id,
            'vehicle_id' => $vehicle->id,
            'allocation_status' => 'allocated',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $customer = Customer::create([
            'name' => 'Test Customer',
            'whatsapp_number' => '628123456789',
        ]);
        $booking = Booking::create([
            'customer_id' => $customer->id,
            'schedule_id' => $schedule->id,
            'vehicle_id' => $vehicle->id,
            'service_type' => 'travel',
            'status' => 'draft',
            'total_amount' => 100000,
        ]);

        return [$booking, $seat];
    }

    public function test_seat_hold_and_confirmation_are_transactional(): void
    {
        [$booking, $seat] = $this->createBookingData();
        $service = app(SeatHoldService::class);

        $held = $service->hold($booking, [$seat->id]);

        $this->assertSame('pending_payment', $held->status);
        $this->assertNotNull($held->booking_code);
        $this->assertCount(1, $held->holds);

        $service->confirm($held);
        $this->assertDatabaseHas('booking_seats', [
            'booking_id' => $held->id,
            'seat_id' => $seat->id,
        ]);
    }

    public function test_second_booking_cannot_hold_same_seat(): void
    {
        [$booking, $seat] = $this->createBookingData();
        $service = app(SeatHoldService::class);
        $held = $service->hold($booking, [$seat->id]);

        $second = $held->replicate();
        $second->booking_code = null;
        $second->status = 'draft';
        $second->save();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Kursi pilihan sudah tidak tersedia');
        $service->hold($second, [$seat->id]);
    }

    public function test_confirm_rejects_expired_hold(): void
    {
        [$booking, $seat] = $this->createBookingData();
        $service = app(SeatHoldService::class);
        $held = $service->hold($booking, [$seat->id]);
        $held->holds()->update(['expires_at' => now()->subMinute()]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Waktu penahanan kursi telah habis');
        $service->confirm($held);
    }
}
