<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Schedule;
use App\Models\SeatHold;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Booking\SeatHoldService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private int $seatOffset = 0;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.payment.midtrans.server_key' => 'key',
            'services.whatsapp.fonnte_token' => 'token',
            'javatekno.demo_mode' => false,
        ]);
        $this->seed();
        Http::fake(function ($request) {
            $url = $request->url();
            if (str_contains($url, 'app.sandbox.midtrans.com')) {
                return Http::response(['token' => 'tok', 'redirect_url' => 'https://pay.test/'.Str::random(6)]);
            }
            if (preg_match('#/v2/([^/]+)/status#', $url, $m)) {
                $payment = Payment::where('provider_reference', $m[1])->first();

                return $payment
                    ? Http::response(['order_id' => $m[1], 'transaction_id' => 'T-'.$payment->id, 'transaction_status' => 'settlement', 'gross_amount' => $payment->amount.'.00'])
                    : Http::response(['status_code' => '404', 'status_message' => "Transaction doesn't exist."]);
            }

            return Http::response(['status' => true, 'id' => ['1']]);
        });
    }

    private function held(string $phone = '081234567890'): Booking
    {
        $schedule = Schedule::orderByDesc('departure_at')->firstOrFail();
        $vehicle = $schedule->vehicles()->firstOrFail();
        $seatId = $vehicle->seatLayoutTemplate->seats()->orderBy('id')->skip($this->seatOffset++)->value('id');
        $this->post(route('booking.store', $schedule), [
            'vehicle_id' => $vehicle->id,
            'customer_name' => 'Uji',
            'id_number' => '3201010101010001',
            'whatsapp_number' => $phone,
            'seat_ids' => [$seatId],
        ])->assertRedirect();
        $booking = Booking::latest('id')->firstOrFail();

        return app(SeatHoldService::class)->hold($booking, [$seatId]);
    }

    /** Booking terkonfirmasi langsung lewat database (melewati alur bayar). */
    private function confirmed(string $type = 'full', string $phone = '081234567890'): Booking
    {
        $booking = $this->held($phone);
        $amount = $type === 'dp' ? (int) round($booking->total_amount * 0.3) : $booking->total_amount;
        Payment::create([
            'booking_id' => $booking->id,
            'provider_reference' => 'REF-'.Str::random(8),
            'method' => 'gateway',
            'payment_type' => $type,
            'amount' => $amount,
            'status' => $type === 'dp' ? 'partially_paid' : 'paid',
            'confirmed_at' => now(),
        ]);
        app(SeatHoldService::class)->confirm($booking->fresh());
        Ticket::create(['booking_id' => $booking->id, 'qr_token' => hash('sha256', Str::uuid()->toString()), 'status' => 'issued', 'issued_at' => now()]);
        if ($type === 'dp') {
            $booking->update(['dp_amount' => $amount, 'dp_due_at' => $booking->schedule->departure_at->copy()->subHours(24)]);
        }

        return $booking->fresh();
    }

    private function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true, 'is_active' => true, 'email_verified_at' => now()]);
    }

    // ---------- Pembatalan ----------

    public function test_customer_cancels_paid_booking_and_refund_deducts_penalty(): void
    {
        $booking = $this->confirmed('full');

        $this->post(route('booking.cancel.own', $booking))->assertRedirect(route('search'));

        $booking->refresh();
        $this->assertSame('cancelled', $booking->status);
        $this->assertSame(0, BookingSeat::where('booking_id', $booking->id)->count());
        $this->assertSame('cancelled', $booking->ticket->status);
        $this->assertSame($booking->total_amount - (int) round($booking->total_amount * 0.3), Refund::where('booking_id', $booking->id)->value('amount'));
        $this->assertTrue(Notification::where('type', 'cancellation')->exists());
    }

    public function test_cancelling_unpaid_booking_releases_seat_without_refund(): void
    {
        $booking = $this->held();
        $this->assertSame(1, SeatHold::where('booking_id', $booking->id)->count());

        $this->post(route('booking.cancel.own', $booking))->assertRedirect(route('search'));

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame(0, SeatHold::where('booking_id', $booking->id)->count());
        $this->assertSame(0, BookingSeat::where('booking_id', $booking->id)->count());
        $this->assertSame(0, Refund::count());
    }

    public function test_dp_only_cancellation_forfeits_dp(): void
    {
        $booking = $this->confirmed('dp');

        $this->post(route('booking.cancel.own', $booking))->assertRedirect(route('search'));

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame(0, Refund::count());
    }

    public function test_cancellation_is_refused_within_two_hours_of_departure(): void
    {
        $booking = $this->held();
        $booking->schedule->update(['departure_at' => now()->addHour()]);

        $this->post(route('booking.cancel.own', $booking))->assertSessionHasErrors('cancel');

        $this->assertSame('pending_payment', $booking->fresh()->status);
    }

    public function test_only_booking_owner_session_can_cancel(): void
    {
        $booking = $this->held();
        $this->flushSession();

        $this->post(route('booking.cancel.own', $booking))->assertNotFound();
        $this->assertSame('pending_payment', $booking->fresh()->status);
    }

    public function test_signed_link_still_cancels(): void
    {
        $booking = $this->held();
        $this->flushSession();

        $this->post(URL::signedRoute('booking.cancel', $booking))->assertRedirect(route('search'));

        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_payment_arriving_after_cancellation_is_refunded_and_issues_no_ticket(): void
    {
        $booking = $this->held();
        $payment = Payment::create([
            'booking_id' => $booking->id, 'provider_reference' => 'JVK-PAY-LATE', 'method' => 'gateway',
            'payment_type' => 'full', 'amount' => $booking->total_amount, 'status' => 'pending',
        ]);
        $this->post(route('booking.cancel.own', $booking))->assertRedirect();

        $this->get(route('booking.payment', $booking))->assertOk()->assertSee('Booking dibatalkan');

        $this->assertSame('refunding', $payment->fresh()->status);
        $this->assertSame($booking->total_amount, Refund::where('booking_id', $booking->id)->value('amount'));
        $this->assertSame(0, Ticket::count());
    }

    // ---------- Pelunasan DP ----------

    public function test_dp_then_settlement_through_gateway(): void
    {
        $booking = $this->held();
        $this->post(route('booking.pay', $booking), ['payment_type' => 'dp', 'method' => 'gateway'])->assertSessionHasNoErrors();
        $dp = Payment::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame((int) round($booking->total_amount * 0.3), $dp->amount);

        $this->get(route('booking.payment', $booking))->assertOk()->assertSee('DP diterima');
        $booking->refresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('partially_paid', $dp->fresh()->status);
        $this->assertSame($booking->total_amount - $dp->amount, $booking->remainingAmount());

        $this->post(route('booking.settle', $booking), ['method' => 'gateway'])->assertSessionHasNoErrors();
        $settlement = Payment::where('payment_type', 'settlement')->firstOrFail();
        $this->assertSame($booking->total_amount - $dp->amount, $settlement->amount);

        $this->get(route('booking.payment', $booking))->assertOk()->assertSee('Pembayaran diterima');
        $booking->refresh();
        $this->assertSame(0, $booking->remainingAmount());
        $this->assertNull($booking->dp_due_at);
        $this->assertTrue(Notification::where('type', 'settlement')->exists());
    }

    public function test_settlement_is_refused_when_already_paid_in_full(): void
    {
        $booking = $this->confirmed('full');

        $this->post(route('booking.settle', $booking), ['method' => 'cash'])->assertSessionHas('status');

        $this->assertSame(0, Payment::where('payment_type', 'settlement')->count());
    }

    public function test_checkin_requires_full_payment_for_dp_booking(): void
    {
        $booking = $this->confirmed('dp');
        $booking->schedule->update(['departure_at' => now()->addMinutes(10)]);
        $this->actingAs($this->admin());

        $this->post(route('admin.check-in.verify'), ['booking_code' => $booking->booking_code])
            ->assertSessionHasErrors(['qr_token' => 'Pembayaran belum lunas. Sisa Rp'.number_format($booking->remainingAmount(), 0, ',', '.').'. Minta pelunasan sebelum check-in.']);

        Payment::create(['booking_id' => $booking->id, 'method' => 'cash', 'payment_type' => 'settlement', 'amount' => $booking->remainingAmount(), 'status' => 'paid']);

        $this->post(route('admin.check-in.verify'), ['booking_code' => $booking->booking_code])->assertSessionHas('status');
    }

    public function test_overdue_dp_is_cancelled_but_settled_dp_is_kept(): void
    {
        $overdue = $this->confirmed('dp', '081111111111');
        $settled = $this->confirmed('dp', '082222222222');
        Payment::create(['booking_id' => $settled->id, 'method' => 'cash', 'payment_type' => 'settlement', 'amount' => $settled->remainingAmount(), 'status' => 'paid']);
        Booking::whereIn('id', [$overdue->id, $settled->id])->update(['dp_due_at' => now()->subMinute()]);

        $this->artisan('app:expire-bookings')->assertSuccessful();

        $this->assertSame('cancelled', $overdue->fresh()->status);
        $this->assertSame($overdue->dp_amount, Refund::where('booking_id', $overdue->id)->value('amount'));
        $this->assertSame('cancelled', $overdue->ticket->fresh()->status);
        $this->assertSame('confirmed', $settled->fresh()->status);
    }

    // ---------- Konfirmasi tunai ----------

    public function test_admin_confirms_cash_payment_once_with_exact_amount(): void
    {
        $booking = $this->held();
        $this->post(route('booking.pay', $booking), ['payment_type' => 'full', 'method' => 'cash'])->assertSessionHas('status');
        $this->actingAs($this->admin());

        $this->get(route('admin.cash-payments.index'))->assertOk()->assertSee($booking->booking_code);

        $this->post(route('booking.confirm-cash', $booking), ['amount' => $booking->total_amount - 1])->assertSessionHasErrors('cash');
        $this->assertSame('pending_payment', $booking->fresh()->status);

        $this->post(route('booking.confirm-cash', $booking), ['amount' => $booking->total_amount])->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->ticket);

        $this->post(route('booking.confirm-cash', $booking), ['amount' => $booking->total_amount])->assertSessionHasErrors('cash');
        $this->assertSame(1, Ticket::count());
        $this->get(route('admin.cash-payments.index'))->assertDontSee($booking->booking_code);
    }

    public function test_cash_settlement_completes_dp_booking(): void
    {
        $booking = $this->confirmed('dp');
        $this->post(route('booking.settle', $booking), ['method' => 'cash'])->assertSessionHas('status');
        $remaining = $booking->remainingAmount();
        $this->actingAs($this->admin());

        $this->post(route('booking.confirm-cash', $booking), ['amount' => $remaining])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(0, $booking->remainingAmount());
        $this->assertNull($booking->dp_due_at);
        $this->assertSame('confirmed', $booking->status);
    }

    public function test_cash_cannot_be_confirmed_after_booking_expired_or_cancelled(): void
    {
        $expired = $this->held('081111111111');
        $this->post(route('booking.pay', $expired), ['payment_type' => 'full', 'method' => 'cash']);
        $expired->update(['payment_expires_at' => now()->subMinute()]);
        $this->artisan('app:expire-bookings')->assertSuccessful();

        $cancelled = $this->held('082222222222');
        $this->post(route('booking.pay', $cancelled), ['payment_type' => 'full', 'method' => 'cash']);
        $this->post(route('booking.cancel.own', $cancelled));

        $this->actingAs($this->admin());
        foreach ([$expired, $cancelled] as $booking) {
            $this->post(route('booking.confirm-cash', $booking), ['amount' => $booking->total_amount])->assertSessionHasErrors('cash');
            $this->assertNotSame('confirmed', $booking->fresh()->status);
        }
        $this->assertSame(0, Ticket::count());
    }

    // ---------- Cek booking ----------

    public function test_lookup_restores_access_with_code_and_phone(): void
    {
        $booking = $this->confirmed('full');
        $this->flushSession();
        $this->get(route('booking.payment', $booking))->assertNotFound();

        $this->post(route('booking.lookup.find'), ['booking_code' => strtolower($booking->booking_code), 'whatsapp_number' => '+62 812-3456-7890'])
            ->assertRedirect(route('booking.payment', $booking));

        $this->get(route('booking.payment', $booking))->assertOk()->assertSee('tiket terbit');
    }

    public function test_lookup_rejects_wrong_phone(): void
    {
        $booking = $this->confirmed('full');
        $this->flushSession();

        $this->post(route('booking.lookup.find'), ['booking_code' => $booking->booking_code, 'whatsapp_number' => '081999999999'])
            ->assertSessionHasErrors('lookup');

        $this->get(route('booking.payment', $booking))->assertNotFound();
    }

    public function test_lookup_page_and_admin_cash_page_render(): void
    {
        $this->get(route('booking.lookup'))->assertOk()->assertSee('Cek booking');
        $this->actingAs($this->admin())->get(route('admin.cash-payments.index'))->assertOk()->assertSee('Pembayaran tunai');
    }
}
