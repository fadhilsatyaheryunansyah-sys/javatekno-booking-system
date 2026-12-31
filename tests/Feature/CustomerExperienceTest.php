<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Schedule;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Booking\SeatAvailability;
use App\Services\Booking\SeatHoldService;
use App\Support\QrCodeSvg;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerExperienceTest extends TestCase
{
    use RefreshDatabase;

    private int $seatOffset = 0;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.whatsapp.fonnte_token' => 'token', 'javatekno.demo_mode' => false]);
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => true, 'id' => ['1']])]);
        Storage::fake('local');
        Storage::fake('public');
        $this->seed();
    }

    private function travelSchedule(): Schedule
    {
        return Schedule::whereHas('route', fn ($q) => $q->where('service_type', 'travel'))->orderByDesc('departure_at')->firstOrFail();
    }

    private function payload(Schedule $schedule, Vehicle $vehicle, array $override = []): array
    {
        $seatId = $vehicle->seatLayoutTemplate->seats()->orderBy('id')->skip($this->seatOffset++)->value('id');

        return array_merge([
            'vehicle_id' => $vehicle->id,
            'customer_name' => 'Budi Santoso',
            'id_number' => '3201010101010001',
            'whatsapp_number' => '081234567890',
            'seat_ids' => [$seatId],
        ], $override);
    }

    private function held(array $override = []): Booking
    {
        $schedule = $this->travelSchedule();
        $vehicle = $schedule->vehicles()->firstOrFail();
        $data = $this->payload($schedule, $vehicle, $override);
        $this->post(route('booking.store', $schedule), $data)->assertSessionHasNoErrors()->assertRedirect();

        return app(SeatHoldService::class)->hold(Booking::latest('id')->firstOrFail(), $data['seat_ids']);
    }

    private function confirmed(): Booking
    {
        $booking = $this->held();
        Payment::create(['booking_id' => $booking->id, 'provider_reference' => 'REF-1', 'method' => 'gateway', 'payment_type' => 'full', 'amount' => $booking->total_amount, 'status' => 'paid', 'confirmed_at' => now()]);
        app(SeatHoldService::class)->confirm($booking->fresh());
        Ticket::create(['booking_id' => $booking->id, 'qr_token' => hash('sha256', 'token-'.$booking->id), 'status' => 'issued', 'issued_at' => now()]);

        return $booking->fresh();
    }

    private function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true, 'is_active' => true, 'email_verified_at' => now()]);
    }

    // ---------- Katalog dan detail kendaraan (poin 1, 2, 3) ----------

    public function test_catalog_lists_cars_and_buses_with_facilities_and_price(): void
    {
        $this->get(route('catalog'))->assertOk()
            ->assertSee('Javatekno Travel 01')->assertSee('Javatekno Bus Pariwisata 01')
            ->assertSee('Kursi Reclining')->assertSee('Rp100.000')->assertSee('Rp180.000');
    }

    public function test_catalog_filters_by_service_type(): void
    {
        $this->get(route('catalog', ['service' => 'bus']))->assertOk()
            ->assertSee('Javatekno Bus Pariwisata 01')->assertDontSee('Javatekno Travel 01');
        $this->get(route('catalog', ['service' => 'travel']))->assertOk()
            ->assertSee('Javatekno Travel 01')->assertDontSee('Javatekno Bus Pariwisata 01');
    }

    public function test_vehicle_detail_shows_specs_facilities_price_and_schedules(): void
    {
        $vehicle = Vehicle::where('name', 'Javatekno Bus Pariwisata 01')->firstOrFail();

        $this->get(route('vehicle.show', $vehicle))->assertOk()
            ->assertSee('20 kursi')->assertSee('Toilet')->assertSee('WiFi')->assertSee('Rp180.000')
            ->assertSee('Bandung - Yogyakarta')->assertSee('kursi tersedia');
    }

    public function test_vehicle_detail_returns_404_for_unavailable_vehicle(): void
    {
        $vehicle = Vehicle::first();
        $vehicle->update(['status' => 'maintenance']);

        $this->get(route('vehicle.show', $vehicle))->assertNotFound();
        $this->get('/armada/99999')->assertNotFound();
    }

    // ---------- Ketersediaan kursi (poin 9) ----------

    public function test_search_and_seat_picker_reflect_taken_seats(): void
    {
        $schedule = $this->travelSchedule();
        $vehicle = $schedule->vehicles()->firstOrFail();
        $availability = app(SeatAvailability::class);
        $this->assertSame(12, $availability->availableCount($schedule, $vehicle));

        $booking = $this->held();
        $takenSeat = $booking->seats()->first();

        $this->assertSame(11, $availability->availableCount($schedule, $vehicle));
        $this->assertContains((int) $takenSeat->seat_id, $availability->takenSeatIds($schedule, $vehicle));
        $this->get(route('search', ['route_id' => $schedule->route_id, 'date' => $schedule->departure_at->timezone('Asia/Jakarta')->toDateString()]))
            ->assertOk()->assertSee('11 kursi');
        $this->get(route('booking.create', [$schedule, $vehicle]))->assertOk()->assertSee('Kursi sudah terisi');
    }

    public function test_store_rejects_a_seat_already_taken(): void
    {
        $schedule = $this->travelSchedule();
        $vehicle = $schedule->vehicles()->firstOrFail();
        $booking = $this->held();
        $takenSeatId = $booking->seats()->value('seat_id');

        $this->post(route('booking.store', $schedule), $this->payload($schedule, $vehicle, ['seat_ids' => [$takenSeatId], 'whatsapp_number' => '082222222222']))
            ->assertSessionHasErrors('seat_ids');
        $this->assertSame(1, Booking::count());
    }

    // ---------- Formulir pemesan (poin 5, 7) ----------

    public function test_booking_form_stores_encrypted_id_email_notes_and_addresses(): void
    {
        $booking = $this->held([
            'contact_email' => 'budi@example.com',
            'notes' => 'Bawa koper besar',
            'pickup_address' => 'Jl. Merdeka 10',
            'dropoff_address' => 'Jl. Sudirman 5, Jakarta',
        ]);

        $this->assertSame('3201010101010001', $booking->fresh()->id_number);
        $this->assertNotSame('3201010101010001', DB::table('bookings')->where('id', $booking->id)->value('id_number'));
        $this->assertSame('budi@example.com', $booking->contact_email);
        $this->assertSame('Jl. Sudirman 5, Jakarta', $booking->dropoff_address);
        $this->assertSame('Jl. Merdeka 10', $booking->pickup_address);
    }

    public function test_booking_form_validates_id_number_and_email(): void
    {
        $schedule = $this->travelSchedule();
        $vehicle = $schedule->vehicles()->firstOrFail();

        $this->post(route('booking.store', $schedule), $this->payload($schedule, $vehicle, ['id_number' => '12345']))->assertSessionHasErrors('id_number');
        $this->post(route('booking.store', $schedule), $this->payload($schedule, $vehicle, ['id_number' => '32010101010100AB']))->assertSessionHasErrors('id_number');
        $this->post(route('booking.store', $schedule), $this->payload($schedule, $vehicle, ['contact_email' => 'bukan-email']))->assertSessionHasErrors('contact_email');
        $this->assertSame(0, Booking::count());
    }

    public function test_booking_form_page_shows_passenger_fields_and_cost_breakdown(): void
    {
        $schedule = $this->travelSchedule();
        $vehicle = $schedule->vehicles()->firstOrFail();

        $this->get(route('booking.create', [$schedule, $vehicle]))->assertOk()
            ->assertSee('Nomor KTP')->assertSee('Email')->assertSee('Alamat tujuan')->assertSee('Rincian biaya')
            ->assertSee('Harga per kursi')->assertSee('Rp100.000');
    }

    // ---------- Tiket digital dan invoice (poin 15) ----------

    public function test_digital_ticket_shows_qr_and_details(): void
    {
        $booking = $this->confirmed();

        $this->get(route('booking.ticket', $booking))->assertOk()
            ->assertSee($booking->booking_code)->assertSee('Budi Santoso')->assertSee('<svg', false)->assertSee('Lunas');
    }

    public function test_ticket_is_not_available_before_payment(): void
    {
        $booking = $this->held();

        $this->get(route('booking.ticket', $booking))->assertRedirect(route('booking.payment', $booking))->assertSessionHasErrors('ticket');
    }

    public function test_invoice_shows_lines_totals_and_status(): void
    {
        $booking = $this->confirmed();

        $this->get(route('booking.invoice', $booking))->assertOk()
            ->assertSee('INV-'.$booking->booking_code)->assertSee('LUNAS')->assertSee('Rincian pembayaran')
            ->assertSee('Rp'.number_format($booking->total_amount, 0, ',', '.'));
    }

    public function test_ticket_and_invoice_require_booking_ownership(): void
    {
        $booking = $this->confirmed();
        $this->flushSession();

        $this->get(route('booking.ticket', $booking))->assertNotFound();
        $this->get(route('booking.invoice', $booking))->assertNotFound();
    }

    public function test_qr_generator_produces_svg_and_rejects_oversized_text(): void
    {
        $svg = QrCodeSvg::make(hash('sha256', 'x'));
        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringContainsString('<path', $svg);
        $this->expectException(\RuntimeException::class);
        QrCodeSvg::make(str_repeat('a', 500));
    }

    // ---------- Status pemesanan (poin 13) ----------

    public function test_status_page_shows_timeline_payments_and_cost_lines(): void
    {
        $booking = $this->confirmed();

        $this->get(route('booking.payment', $booking))->assertOk()
            ->assertSee('Tahapan pemesanan')->assertSee('Riwayat pembayaran')->assertSee('Tiket digital')->assertSee('1 kursi ×');
    }

    public function test_status_page_is_read_only_for_cancelled_booking(): void
    {
        $booking = $this->held();
        $this->post(route('booking.cancel.own', $booking))->assertRedirect();

        $this->get(route('booking.payment', $booking))->assertOk()
            ->assertSee('Booking dibatalkan')->assertDontSee('Proses pembayaran')->assertDontSee('Batalkan booking');
    }

    // ---------- Transfer manual dan bukti pembayaran (poin 12) ----------

    private function startTransfer(Booking $booking, string $type = 'full'): Payment
    {
        $this->post(route('booking.pay', $booking), ['payment_type' => $type, 'method' => 'transfer'])->assertSessionHasNoErrors();

        return Payment::where('booking_id', $booking->id)->where('method', 'transfer')->latest('id')->firstOrFail();
    }

    public function test_transfer_instructions_show_bank_details(): void
    {
        $booking = $this->held();
        $payment = $this->startTransfer($booking);

        $this->assertSame('pending', $payment->status);
        $this->get(route('booking.payment', $booking))->assertOk()
            ->assertSee('Transfer bank')->assertSee('1234567890')->assertSee('Unggah bukti');
    }

    public function test_proof_upload_then_admin_verifies_and_ticket_is_issued(): void
    {
        $booking = $this->held();
        $payment = $this->startTransfer($booking);
        $holdBefore = $booking->fresh()->payment_expires_at;

        $this->post(route('booking.proof.upload', [$booking, $payment]), ['proof' => UploadedFile::fake()->image('bukti.jpg')])
            ->assertSessionHasNoErrors();

        $payment->refresh();
        $this->assertSame('awaiting_verification', $payment->status);
        Storage::disk('local')->assertExists($payment->proof_path);
        $this->assertTrue($booking->fresh()->payment_expires_at->gt($holdBefore));
        $this->assertTrue(Notification::where('type', 'proof_received')->exists());

        $this->actingAs($this->admin());
        $this->get(route('admin.cash-payments.index'))->assertOk()->assertSee($booking->booking_code)->assertSee('Lihat bukti');
        $this->get(route('admin.payments.proof', $payment))->assertOk();

        $this->post(route('admin.payments.verify', $payment))->assertSessionHasNoErrors();

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->ticket);
        $this->assertTrue(Notification::where('type', 'ticket')->exists());
    }

    public function test_admin_can_reject_proof_and_customer_can_upload_again(): void
    {
        $booking = $this->held();
        $payment = $this->startTransfer($booking);
        $this->post(route('booking.proof.upload', [$booking, $payment]), ['proof' => UploadedFile::fake()->image('salah.jpg')]);
        $first = $payment->fresh()->proof_path;

        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.payments.reject', $payment), ['reason' => 'Nominal tidak sesuai'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $payment->fresh()->status);
        $this->assertTrue(Notification::where('type', 'proof_rejected')->where('body', 'like', '%Nominal tidak sesuai%')->exists());
        $this->get(route('booking.payment', $booking))->assertSee('Bukti ditolak: Nominal tidak sesuai');

        $this->post(route('booking.proof.upload', [$booking, $payment]), ['proof' => UploadedFile::fake()->image('benar.png')])->assertSessionHasNoErrors();

        $payment->refresh();
        $this->assertSame('awaiting_verification', $payment->status);
        $this->assertNull($payment->rejection_reason);
        $this->assertNotSame($first, $payment->proof_path);
        Storage::disk('local')->assertMissing($first);
        $this->post(route('admin.payments.verify', $payment))->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_reject_requires_a_reason_and_verify_requires_proof(): void
    {
        $booking = $this->held();
        $payment = $this->startTransfer($booking);
        $this->actingAs($this->admin());

        $this->post(route('admin.payments.verify', $payment))->assertSessionHasErrors('verify');
        $this->assertSame('pending_payment', $booking->fresh()->status);
        $this->post(route('admin.payments.reject', $payment), ['reason' => ''])->assertSessionHasErrors('reason');
    }

    public function test_proof_upload_validates_file_type_and_ownership(): void
    {
        $booking = $this->held();
        $payment = $this->startTransfer($booking);

        $this->post(route('booking.proof.upload', [$booking, $payment]), ['proof' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])->assertSessionHasErrors('proof');
        $this->post(route('booking.proof.upload', [$booking, $payment]), ['proof' => UploadedFile::fake()->create('besar.pdf', 5000, 'application/pdf')])->assertSessionHasErrors('proof');
        $this->post(route('booking.proof.upload', [$booking, $payment]), ['proof' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf')])->assertSessionHasNoErrors();

        $this->flushSession();
        $this->post(route('booking.proof.upload', [$booking, $payment]), ['proof' => UploadedFile::fake()->image('x.jpg')])->assertNotFound();
    }

    public function test_method_cannot_change_while_proof_is_under_review(): void
    {
        $booking = $this->held();
        $payment = $this->startTransfer($booking);
        $this->post(route('booking.proof.upload', [$booking, $payment]), ['proof' => UploadedFile::fake()->image('b.jpg')]);

        $this->post(route('booking.pay', $booking), ['payment_type' => 'full', 'method' => 'cash'])->assertSessionHasErrors('payment');

        $this->assertSame(0, Payment::where('method', 'cash')->count());
    }

    public function test_switching_method_before_proof_replaces_the_pending_manual_payment(): void
    {
        $booking = $this->held();
        $transfer = $this->startTransfer($booking);

        $this->post(route('booking.pay', $booking), ['payment_type' => 'full', 'method' => 'cash'])->assertSessionHasNoErrors();

        $this->assertSame('failed', $transfer->fresh()->status);
        $this->assertSame(1, Payment::where('method', 'cash')->where('status', 'pending')->count());
    }

    public function test_dp_settlement_by_transfer(): void
    {
        $booking = $this->held();
        $dp = $this->startTransfer($booking, 'dp');
        $this->post(route('booking.proof.upload', [$booking, $dp]), ['proof' => UploadedFile::fake()->image('dp.jpg')]);
        $this->actingAs($this->admin())->post(route('admin.payments.verify', $dp))->assertSessionHasNoErrors();
        $booking->refresh();
        $this->assertSame('partially_paid', $dp->fresh()->status);
        $this->assertGreaterThan(0, $booking->remainingAmount());

        $this->post(route('booking.settle', $booking), ['method' => 'transfer'])->assertSessionHasNoErrors();
        $settlement = Payment::where('payment_type', 'settlement')->firstOrFail();
        $this->assertSame($booking->remainingAmount(), $settlement->amount);
        $this->post(route('booking.proof.upload', [$booking, $settlement]), ['proof' => UploadedFile::fake()->image('lunas.jpg')]);
        $this->post(route('admin.payments.verify', $settlement))->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(0, $booking->remainingAmount());
        $this->assertNull($booking->dp_due_at);
    }

    public function test_cancelling_with_unverified_proof_flags_a_refund_for_review(): void
    {
        $booking = $this->held();
        $payment = $this->startTransfer($booking);
        $this->post(route('booking.proof.upload', [$booking, $payment]), ['proof' => UploadedFile::fake()->image('b.jpg')]);

        $this->post(route('booking.cancel.own', $booking))->assertRedirect();

        $this->assertSame('failed', $payment->fresh()->status);
        $refund = Refund::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame($payment->amount, $refund->amount);
        $this->assertStringContainsString('mutasi rekening', $refund->reason);
    }

    // ---------- Admin ----------

    public function test_admin_booking_pages_show_passenger_id_number(): void
    {
        $booking = $this->confirmed();
        $this->actingAs($this->admin());

        $this->get(route('admin.bookings.index', ['q' => 'Budi']))->assertOk()->assertSee($booking->booking_code);
        $this->get(route('admin.bookings.show', $booking))->assertOk()->assertSee('3201010101010001')->assertSee('Budi Santoso');
    }

    public function test_admin_pages_are_closed_to_guests(): void
    {
        $booking = $this->confirmed();
        $this->flushSession();

        $this->get(route('admin.bookings.show', $booking))->assertRedirect();
        $this->get(route('admin.cash-payments.index'))->assertRedirect();
    }

    public function test_admin_uploads_vehicle_photo_and_facilities_shown_to_customers(): void
    {
        $vehicle = Vehicle::where('name', 'Javatekno Travel 01')->firstOrFail();
        $this->actingAs($this->admin());

        $this->put(route('admin.vehicles.update', $vehicle), [
            'vehicle_type_id' => $vehicle->vehicle_type_id,
            'seat_layout_template_id' => $vehicle->seat_layout_template_id,
            'registration_number' => $vehicle->registration_number,
            'name' => $vehicle->name,
            'capacity' => $vehicle->capacity,
            'status' => 'available',
            'photo' => UploadedFile::fake()->image('mobil.jpg', 600, 400),
            'facility_ids' => [],
            'new_facilities' => 'Selimut, Air Mineral',
        ])->assertSessionHasNoErrors();

        $vehicle->refresh();
        $this->assertNotNull($vehicle->photo_path);
        Storage::disk('public')->assertExists($vehicle->photo_path);
        $this->assertEqualsCanonicalizing(['Selimut', 'Air Mineral'], $vehicle->facilities()->pluck('name')->all());

        auth()->logout();
        $this->get($vehicle->photoUrl())->assertOk();
        $this->get(route('vehicle.show', $vehicle))->assertOk()->assertSee('Selimut')->assertSee($vehicle->photoUrl());
        $this->get('/media/../.env')->assertNotFound();
    }
}
