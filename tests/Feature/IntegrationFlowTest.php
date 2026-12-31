<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Schedule;
use App\Services\Booking\SeatHoldService;
use App\Services\WhatsApp\FonnteWhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class IntegrationFlowTest extends TestCase
{
    use RefreshDatabase;

    private function heldBooking(): Booking
    {
        $this->seed();
        $schedule = Schedule::orderByDesc('departure_at')->firstOrFail();
        $vehicle = $schedule->vehicles()->firstOrFail();
        $this->post(route('booking.store', $schedule), [
            'vehicle_id' => $vehicle->id,
            'customer_name' => 'Uji',
            'id_number' => '3201010101010001',
            'whatsapp_number' => '081234567890',
            'seat_ids' => [$vehicle->seatLayoutTemplate->seats()->value('id')],
        ])->assertRedirect();
        $booking = Booking::firstOrFail();

        return app(SeatHoldService::class)->hold($booking, session('booking_seat_ids'));
    }

    public function test_return_from_midtrans_confirms_after_pending_then_settlement(): void
    {
        config(['services.payment.midtrans.server_key' => 'key', 'services.whatsapp.fonnte_token' => 'token', 'javatekno.demo_mode' => false]);
        $booking = $this->heldBooking();
        Payment::create(['booking_id' => $booking->id, 'provider_reference' => 'ORDER-1', 'method' => 'gateway', 'payment_type' => 'full', 'amount' => 100000, 'status' => 'pending']);
        $state = 'pending';
        Http::fake([
            'api.sandbox.midtrans.com/*' => function () use (&$state) {
                return Http::response(['order_id' => 'ORDER-1', 'transaction_id' => 'T1', 'transaction_status' => $state, 'gross_amount' => '100000.00']);
            },
            'api.fonnte.com/*' => Http::response(['status' => true, 'id' => ['1']]),
        ]);

        $this->get(route('booking.payment', $booking))->assertOk();
        $this->assertSame('pending_payment', $booking->fresh()->status);

        $state = 'settlement';
        $this->get(route('booking.payment', $booking))->assertOk()->assertSee('tiket terbit');
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->ticket);
    }

    public function test_expired_booking_releases_seat(): void
    {
        $booking = $this->heldBooking();
        $booking->update(['payment_expires_at' => now()->subMinute()]);
        $this->artisan('app:expire-bookings')->assertSuccessful();
        $this->assertDatabaseCount('booking_seats', 0);
    }

    public function test_fonnte_rejection_is_not_treated_as_sent(): void
    {
        config(['services.whatsapp.fonnte_token' => 'token']);
        Http::fake(['*' => Http::response(['status' => false, 'reason' => 'device disconnected'])]);
        $this->expectException(RuntimeException::class);
        app(FonnteWhatsAppService::class)->send('081234567890', 'tes');
    }

    private function payAs(Booking $booking, string $type = 'full')
    {
        return $this->post(route('booking.pay', $booking), ['payment_type' => $type, 'method' => 'gateway']);
    }

    public function test_otp_request_has_cooldown(): void
    {
        config(['javatekno.demo_mode' => true]);
        $booking = $this->heldBooking();
        $number = $booking->customer->whatsapp_number;
        $this->post(route('booking.otp.request', $booking), ['whatsapp_number' => $number])->assertSessionHasNoErrors();
        $this->post(route('booking.otp.request', $booking), ['whatsapp_number' => $number])->assertSessionHasErrors('otp');
        $this->assertSame(1, \App\Models\WhatsAppOtp::where('whatsapp_number', $number)->count());
    }

    public function test_superseded_otp_message_is_not_sent(): void
    {
        config(['services.whatsapp.fonnte_token' => 'token']);
        Http::fake();
        $old = \App\Models\Notification::create(['destination' => '628111', 'type' => 'otp', 'template' => 't', 'body' => 'lama', 'status' => 'queued']);
        $new = new \App\Models\Notification(['destination' => '628111', 'type' => 'otp', 'template' => 't', 'body' => 'baru', 'status' => 'queued']);
        $new->forceFill(['created_at' => now()->addSecond()])->save();

        (new \App\Jobs\SendWhatsAppNotification($old))->handle(app(FonnteWhatsAppService::class));

        Http::assertNothingSent();
        $this->assertSame('failed', $old->fresh()->status);
    }

    public function test_repeated_pay_reuses_same_transaction(): void
    {
        config(['services.payment.midtrans.server_key' => 'key', 'javatekno.demo_mode' => false]);
        $booking = $this->heldBooking();
        Http::fake([
            'app.sandbox.midtrans.com/*' => Http::response(['token' => 'tok', 'redirect_url' => 'https://pay.test/tok']),
            'api.sandbox.midtrans.com/*' => Http::response(['status_code' => '404', 'status_message' => "Transaction doesn't exist."]),
        ]);

        $this->payAs($booking)->assertSessionHas('snap_redirect_url', 'https://pay.test/tok');
        $this->payAs($booking)->assertSessionHas('snap_redirect_url', 'https://pay.test/tok');

        $this->assertSame(1, Payment::where('booking_id', $booking->id)->count());
        $this->get(route('booking.payment', $booking))->assertOk()->assertSee('Menunggu pembayaran')->assertSee('https://pay.test/tok');
    }

    public function test_connection_failure_shows_honest_message(): void
    {
        config(['services.payment.midtrans.server_key' => 'key', 'javatekno.demo_mode' => false]);
        $booking = $this->heldBooking();
        Http::fake(['*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout')]);

        $response = $this->payAs($booking);

        $response->assertSessionHasErrors(['payment' => 'Tidak dapat terhubung ke Midtrans. Periksa koneksi internet, lalu coba lagi.']);
        $this->assertSame('failed', Payment::where('booking_id', $booking->id)->first()->status);
    }
}
