<?php

namespace Tests\Feature;

use App\Models\Schedule;
use App\Models\SeatLayoutTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeatLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_layout_and_disabled_seat_cannot_be_picked(): void
    {
        $this->seed();
        $admin = User::factory()->create(['is_super_admin' => true, 'is_active' => true]);

        $this->actingAs($admin)->post('/admin/seat-layouts', ['name' => 'Bus 2-3', 'configuration' => '2-3', 'capacity' => 12, 'toilet' => 1])
            ->assertSessionHasNoErrors();
        $layout = SeatLayoutTemplate::where('name', 'Bus 2-3')->firstOrFail();
        $this->assertSame(12, $layout->seats()->count());
        $seat = $layout->seats()->where('seat_code', '1A')->firstOrFail();
        $this->patch("/admin/seat-layouts/seats/{$seat->id}");
        $this->assertFalse($seat->fresh()->active);

        $schedule = Schedule::whereHas('vehicles')->firstOrFail();
        $vehicle = $schedule->vehicles()->firstOrFail();
        $vehicle->update(['seat_layout_template_id' => $layout->id]);

        $this->get(route('booking.create', [$schedule, $vehicle]))->assertOk()
            ->assertSee('Kursi 1A: Tidak tersedia')->assertSee('Toilet');
    }
}
