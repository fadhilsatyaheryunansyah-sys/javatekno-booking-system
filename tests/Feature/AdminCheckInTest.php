<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Route;
use App\Models\Schedule;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCheckInTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_super_admin_cannot_open_admin_dashboard(): void
    {
        $user = User::factory()->create(['is_super_admin' => false, 'is_active' => true]);

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_super_admin_can_check_in_valid_ticket_once(): void
    {
        $admin = User::factory()->create([
            'is_super_admin' => true,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $type = VehicleType::create(['name' => 'Travel', 'service_type' => 'travel', 'active' => true]);
        $vehicle = Vehicle::create([
            'vehicle_type_id' => $type->id,
            'registration_number' => 'D 9999 JV',
            'name' => 'Travel Test',
            'capacity' => 12,
            'status' => 'available',
        ]);
        $route = Route::create([
            'name' => 'Test Route',
            'origin' => 'A',
            'destination' => 'B',
            'service_type' => 'travel',
            'estimated_duration_minutes' => 60,
            'active' => true,
        ]);
        $schedule = Schedule::create([
            'route_id' => $route->id,
            'departure_at' => now()->addMinutes(20),
            'estimated_duration_minutes' => 60,
            'status' => 'scheduled',
        ]);
        $customer = Customer::create(['name' => 'Customer', 'whatsapp_number' => '628123']);
        $booking = Booking::create([
            'booking_code' => 'JVK-2026-1001',
            'customer_id' => $customer->id,
            'schedule_id' => $schedule->id,
            'vehicle_id' => $vehicle->id,
            'service_type' => 'travel',
            'status' => 'confirmed',
            'total_amount' => 100000,
        ]);
        $ticket = Ticket::create([
            'booking_id' => $booking->id,
            'qr_token' => str_repeat('a', 64),
            'status' => 'issued',
            'issued_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post('/admin/check-in', ['booking_code' => $booking->booking_code])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('check_ins', [
            'ticket_id' => $ticket->id,
            'result' => 'valid',
            'checked_by' => $admin->id,
        ]);
    }
}
