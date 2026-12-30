<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Route;
use App\Models\Schedule;
use App\Models\Ticket;
use App\Models\Vehicle;
use App\Models\VehicleType;
use App\Services\Payment\MidtransPaymentService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function booking(): Booking
    {
        $type = VehicleType::create(['name' => 'Travel', 'service_type' => 'travel', 'active' => true]);
        $vehicle = Vehicle::create([
            'vehicle_type_id' => $type->id, 'registration_number' => 'AE 1 JV',
            'name' => 'Javatekno 1', 'capacity' => 1, 'status' => 'available',
        ]);
        $route = Route::create([
            'name' => 'Ponorogo - Surabaya', 'origin' => 'Ponorogo', 'destination' => 'Surabaya',
            'service_type' => 'travel', 'estimated_duration_minutes' => 240, 'active' => true,
        ]);
        $schedule = Schedule::create([
            'route_id' => $route->id, 'departure_at' => now()->addDays(3),
            'estimated_duration_minutes' => 240, 'status' => 'scheduled',
        ]);
        $customer = Customer::create(['name' => 'Uji', 'whatsapp_number' => '628000000001']);
        $customer->forceFill(['whatsapp_verified_at' => now()])->save();

        return Booking::create([
            'customer_id' => $customer->id, 'schedule_id' => $schedule->id, 'vehicle_id' => $vehicle->id,
            'service_type' => 'travel', 'status' => 'draft', 'total_amount' => 100000,
        ]);
    }

    public function test_other_visitor_cannot_access_booking(): void
    {
        $booking = $this->booking();

        $this->get(route('booking.payment', $booking))->assertNotFound();
        $this->post(route('booking.pay', $booking), ['payment_type' => 'full', 'method' => 'gateway'])->assertNotFound();
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_gateway_choice_alone_does_not_issue_ticket(): void
    {
        config([
            'javatekno.demo_mode' => false,
            'services.payment.midtrans.server_key' => '',
        ]);
        $booking = $this->booking();

        $booking->update(['status' => 'pending_payment']);

        $this->withSession(['owned_bookings' => [$booking->id]])
            ->post(route('booking.pay', $booking), ['payment_type' => 'full', 'method' => 'gateway'])
            ->assertRedirect();

        $this->assertDatabaseMissing('payments', ['booking_id' => $booking->id, 'status' => 'paid']);
        $this->assertSame(0, Ticket::count());
    }

    public function test_otp_is_never_shown_outside_demo_mode(): void
    {
        config(['javatekno.demo_mode' => false]);
        $booking = $this->booking();

        $this->withSession(['owned_bookings' => [$booking->id]])
            ->post(route('booking.otp.request', $booking), ['whatsapp_number' => '628000000001'])
            ->assertSessionMissing('otp_code_demo')
            ->assertSessionHasErrors('otp');
    }

    public function test_demo_mode_is_ignored_in_production(): void
    {
        config(['javatekno.demo_mode' => true]);
        $booking = $this->booking();
        $this->app['env'] = 'production';

        $this->withoutMiddleware(PreventRequestForgery::class)
            ->withSession(['owned_bookings' => [$booking->id]])
            ->post(route('booking.otp.request', $booking), ['whatsapp_number' => '628000000001'])
            ->assertSessionMissing('otp_code_demo');
    }

    public function test_webhook_is_rejected_without_secret_or_valid_signature(): void
    {
        $payload = [
            'event_id' => 'evt-test',
            'provider_reference' => 'X',
            'status' => 'paid',
            'amount' => 100000,
            'currency' => 'IDR',
        ];

        config(['services.payment.webhook_secret' => '']);
        $this->postJson(route('payment.webhook'), $payload)->assertStatus(503);

        config(['services.payment.webhook_secret' => 'rahasia']);
        $this->postJson(route('payment.webhook'), $payload, ['X-Signature' => 'sha256=salah'])->assertStatus(401);
    }

    public function test_webhook_rejects_amount_mismatch(): void
    {
        $booking = $this->booking();
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'provider_reference' => 'PAY-100',
            'method' => 'gateway',
            'payment_type' => 'full',
            'amount' => 100000,
            'status' => 'pending',
        ]);

        $payload = [
            'event_id' => 'evt-mismatch',
            'provider_reference' => $payment->provider_reference,
            'status' => 'paid',
            'amount' => 90000,
            'currency' => 'IDR',
        ];
        $body = json_encode($payload);
        config(['services.payment.webhook_secret' => 'rahasia']);

        $this->postJson(route('payment.webhook'), $payload, [
            'X-Signature' => 'sha256='.hash_hmac('sha256', $body, 'rahasia'),
        ])->assertStatus(422);
    }

    public function test_webhook_replay_is_idempotent(): void
    {
        $booking = $this->booking();
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'provider_reference' => 'PAY-200',
            'method' => 'gateway',
            'payment_type' => 'full',
            'amount' => 100000,
            'status' => 'paid',
        ]);

        $payload = [
            'event_id' => 'evt-replay',
            'provider_reference' => $payment->provider_reference,
            'status' => 'paid',
            'amount' => 100000,
            'currency' => 'IDR',
        ];
        $body = json_encode($payload);
        config(['services.payment.webhook_secret' => 'rahasia']);

        $this->postJson(route('payment.webhook'), $payload, [
            'X-Signature' => 'sha256='.hash_hmac('sha256', $body, 'rahasia'),
        ])
            ->assertOk()
            ->assertJson(['status' => 'ok', 'idempotent' => true]);

        $this->postJson(route('payment.webhook'), $payload, [
            'X-Signature' => 'sha256='.hash_hmac('sha256', $body, 'rahasia'),
        ])
            ->assertOk()
            ->assertJson(['status' => 'ok', 'idempotent' => true]);
    }

    public function test_midtrans_signature_is_verified(): void
    {
        config(['services.payment.midtrans.server_key' => 'server-secret']);

        $payload = [
            'order_id' => 'JVK-PAY-1',
            'status_code' => '200',
            'gross_amount' => '100000',
        ];
        $payload['signature_key'] = hash('sha512',
            $payload['order_id'].$payload['status_code'].($payload['gross_amount'] ?? '').'server-secret'
        );

        $service = app(MidtransPaymentService::class);
        $this->assertTrue($service->verifySignature($payload));

        $payload['gross_amount'] = '90000';
        $this->assertFalse($service->verifySignature($payload));
    }
}
