<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use App\Support\Captcha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JuknisGapsTest extends TestCase
{
    use RefreshDatabase;

    public function test_captcha_answer_is_single_use(): void
    {
        preg_match('/(\d) \+ (\d)/', Captcha::question(), $m);
        $answer = (string) ($m[1] + $m[2]);
        $this->assertTrue(Captcha::passes($answer));
        $this->assertFalse(Captcha::passes($answer));
    }

    public function test_admin_pages_and_message_template(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->create(['is_super_admin' => true, 'is_active' => true]));
        foreach (['/admin/customers', '/admin/pickups', '/admin/templates', '/admin/bookings', '/admin/routes'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->post('/admin/templates', ['templates' => ['otp' => 'tanpa isi']])->assertSessionHasErrors();
        $this->post('/admin/templates', ['templates' => ['otp' => 'Halo. {pesan}']])->assertSessionHasNoErrors();
        $sent = Notification::create(['destination' => '628111', 'type' => 'otp', 'body' => 'Kode 123456', 'status' => 'queued']);
        $this->assertSame('Halo. Kode 123456', $sent->body);
    }

    public function test_captcha_blocks_booking_and_admin_can_reject_it(): void
    {
        $this->seed();
        $schedule = \App\Models\Schedule::whereHas('vehicles')->firstOrFail();
        $vehicle = $schedule->vehicles()->firstOrFail();
        $seat = $vehicle->seatLayoutTemplate->seats()->where('active', true)->firstOrFail();
        $data = ['vehicle_id' => $vehicle->id, 'customer_name' => 'Budi', 'whatsapp_number' => '081234567890',
            'id_number' => '3502000000000001', 'seat_ids' => [$seat->id]];

        config(['javatekno.captcha' => true]);
        $this->post(route('booking.store', $schedule), $data + ['captcha' => '999'])->assertSessionHasErrors('captcha');
        $this->assertSame(0, \App\Models\Booking::count());

        $this->withSession(['captcha_answer' => 7])->post(route('booking.store', $schedule), $data + ['captcha' => '7'])
            ->assertSessionHasNoErrors();
        $booking = \App\Models\Booking::firstOrFail();

        $this->actingAs(User::factory()->create(['is_super_admin' => true, 'is_active' => true]));
        $this->get(route('admin.bookings.show', $booking->id))->assertOk()->assertSee('Tolak pesanan');
        $this->post(route('admin.bookings.reject', $booking->id), ['reason' => 'Armada rusak'])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('rejected', $booking->fresh()->admin_decision);
    }
}
