<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Ticket;
use App\Models\WhatsAppOtp;
use App\Services\Audit\AuditService;
use App\Services\Booking\SeatHoldService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class BookingController extends Controller
{
    public function create(Schedule $schedule, int $vehicle): View
    {
        $schedule->load(['route.pickupPoints', 'vehicles.vehicleType', 'vehicles.seatLayoutTemplate.seats']);
        $vehicleModel = $schedule->vehicles()->with(['seatLayoutTemplate.seats'])->findOrFail($vehicle);

        return view('booking.create', [
            'schedule' => $schedule,
            'vehicle' => $vehicleModel,
        ]);
    }

    public function store(Request $request, Schedule $schedule, SeatHoldService $holds)
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'customer_name' => ['required', 'string', 'max:120'],
            'whatsapp_number' => ['required', 'string', 'max:30'],
            'pickup_point_id' => ['nullable', 'integer', 'exists:pickup_points,id'],
            'seat_ids' => ['required', 'array', 'min:1'],
            'seat_ids.*' => ['required', 'integer', 'exists:seats,id'],
        ]);

        $customer = Customer::firstOrCreate(
            ['whatsapp_number' => $validated['whatsapp_number']],
            ['name' => $validated['customer_name']]
        );
        $customer->update(['name' => $validated['customer_name']]);

        $vehicle = $schedule->vehicles()->findOrFail($validated['vehicle_id']);
        $tariff = $schedule->route->tariffs()
            ->where('vehicle_type_id', $vehicle->vehicle_type_id)
            ->where('valid_from', '<=', now()->toDateString())
            ->where(fn ($query) => $query->whereNull('valid_until')->orWhere('valid_until', '>=', now()->toDateString()))
            ->latest('valid_from')
            ->first();

        if (! $tariff) {
            abort(422, 'Tarif untuk jadwal dan jenis kendaraan belum tersedia.');
        }

        $booking = Booking::create([
            'customer_id' => $customer->id,
            'schedule_id' => $schedule->id,
            'vehicle_id' => $vehicle->id,
            'pickup_point_id' => $validated['pickup_point_id'] ?? null,
            'service_type' => $schedule->route->service_type,
            'status' => 'draft',
            'total_amount' => $tariff->price_per_seat * count($validated['seat_ids']),
        ]);

        try {
            $booking = $holds->hold($booking, $validated['seat_ids']);
        } catch (RuntimeException $exception) {
            $booking->delete();

            return back()->withInput()->withErrors(['seat_ids' => $exception->getMessage()]);
        }

        return redirect()->route('booking.payment', $booking);
    }

    public function payment(Booking $booking): View
    {
        abort_unless(in_array($booking->status, ['draft', 'pending_payment'], true), 404);

        return view('booking.payment', ['booking' => $booking->load(['customer', 'schedule.route', 'vehicle'])]);
    }

    public function requestOtp(Request $request, Booking $booking)
    {
        $request->validate(['whatsapp_number' => ['required', 'string']]);
        abort_unless($request->string('whatsapp_number')->toString() === $booking->customer->whatsapp_number, 422);

        $code = (string) random_int(100000, 999999);
        WhatsAppOtp::where('whatsapp_number', $booking->customer->whatsapp_number)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        WhatsAppOtp::create([
            'whatsapp_number' => $booking->customer->whatsapp_number,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(5),
        ]);

        return back()->with('otp_code_demo', $code)
            ->with('status', 'Kode OTP dibuat untuk lingkungan development.');
    }

    public function verifyOtp(Request $request, Booking $booking)
    {
        $validated = $request->validate(['otp' => ['required', 'digits:6']]);

        $otp = WhatsAppOtp::where('whatsapp_number', $booking->customer->whatsapp_number)
            ->whereNull('consumed_at')
            ->latest()
            ->first();

        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= 5 || ! Hash::check($validated['otp'], $otp->code_hash)) {
            if ($otp) {
                $otp->increment('attempts');
            }

            return back()->withErrors(['otp' => 'OTP tidak valid atau telah kedaluwarsa.']);
        }

        $otp->update(['consumed_at' => now()]);
        $booking->customer->update(['whatsapp_verified_at' => now()]);

        return back()->with('status', 'Nomor WhatsApp berhasil diverifikasi.');
    }

    public function pay(Request $request, Booking $booking, SeatHoldService $holds)
    {
        $validated = $request->validate([
            'payment_type' => ['required', 'in:full,dp,cash'],
            'method' => ['required', 'in:gateway,cash'],
        ]);

        $booking->load('customer');
        if (! $booking->customer->whatsapp_verified_at) {
            return back()->withErrors(['otp' => 'Verifikasi WhatsApp sebelum melanjutkan pembayaran.']);
        }

        $amount = $validated['payment_type'] === 'dp'
            ? (int) round($booking->total_amount * (float) config('javatekno.dp_percentage', 0))
            : $booking->total_amount;

        if ($amount <= 0) {
            abort(422, 'Persentase DP belum dikonfigurasi.');
        }

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'provider_reference' => $validated['method'] === 'gateway'
                ? 'DEV-'.Str::upper(Str::random(20))
                : null,
            'method' => $validated['method'],
            'payment_type' => $validated['payment_type'],
            'amount' => $amount,
            'status' => $validated['method'] === 'cash' ? 'pending' : 'pending',
        ]);

        if ($validated['method'] === 'cash') {
            return back()->with('status', 'Instruksi tunai dibuat. Menunggu konfirmasi Super Admin.');
        }

        $payment->update(['status' => 'paid', 'confirmed_at' => now()]);
        $holds->confirm($booking);
        Ticket::firstOrCreate(
            ['booking_id' => $booking->id],
            ['qr_token' => hash('sha256', Str::uuid()->toString()), 'status' => 'issued', 'issued_at' => now()]
        );

        return redirect()->route('booking.payment', $booking->fresh())
            ->with('status', 'Pembayaran dikonfirmasi dan tiket QR diterbitkan.');
    }

    public function confirmCash(Request $request, Booking $booking, SeatHoldService $holds, AuditService $audit)
    {
        $before = $booking->only(['status', 'total_amount']);
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:'.$booking->total_amount],
        ]);

        $payment = $booking->payments()->where('method', 'cash')->latest()->firstOrFail();
        $payment->update([
            'amount' => $validated['amount'],
            'status' => 'paid',
            'confirmed_by' => $request->user()->id,
            'confirmed_at' => now(),
        ]);

        $holds->confirm($booking);
        Ticket::firstOrCreate(
            ['booking_id' => $booking->id],
            ['qr_token' => hash('sha256', Str::uuid()->toString()), 'status' => 'issued', 'issued_at' => now()]
        );
        $audit->record($request, 'confirm_cash_payment', 'booking', $booking->id, $before, $booking->fresh()->only(['status', 'total_amount']));

        return back()->with('status', 'Pembayaran tunai dikonfirmasi dan tiket diterbitkan.');
    }

    public function paymentWebhook(Request $request, SeatHoldService $holds)
    {
        $secret = (string) config('services.payment.webhook_secret');
        if ($secret !== '') {
            $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
            if (! hash_equals($expected, (string) $request->header('X-Signature'))) {
                abort(401, 'Signature webhook tidak valid.');
            }
        }

        $payload = $request->validate([
            'provider_reference' => ['required', 'string'],
            'booking_code' => ['nullable', 'string'],
            'status' => ['required', 'in:paid,failed,pending'],
        ]);

        $payment = Payment::where('provider_reference', $payload['provider_reference'])->first();
        if (! $payment && ! empty($payload['booking_code'])) {
            $booking = Booking::where('booking_code', $payload['booking_code'])->first();
            $payment = $booking?->payments()->where('method', 'gateway')->latest()->first();
        }
        if (! $payment) {
            abort(404, 'Referensi pembayaran tidak ditemukan.');
        }
        if ($payment->status === 'paid') {
            return response()->json(['status' => 'ok', 'idempotent' => true]);
        }

        $payment->update([
            'status' => $payload['status'],
            'provider_payload' => $payload,
            'confirmed_at' => $payload['status'] === 'paid' ? now() : null,
        ]);

        if ($payload['status'] === 'paid') {
            $holds->confirm($payment->booking);
            Ticket::firstOrCreate(
                ['booking_id' => $payment->booking_id],
                ['qr_token' => hash('sha256', Str::uuid()->toString()), 'status' => 'issued', 'issued_at' => now()]
            );
        }

        return response()->json(['status' => 'ok']);
    }
}
