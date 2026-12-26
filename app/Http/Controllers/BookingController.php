<?php

namespace App\Http\Controllers;

use App\Jobs\SendWhatsAppNotification;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Customer;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\Refund;
use App\Models\Schedule;
use App\Models\Ticket;
use App\Models\WhatsAppOtp;
use App\Services\Audit\AuditService;
use App\Services\Booking\SeatHoldService;
use App\Services\Payment\MidtransPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class BookingController extends Controller
{
    public function cancel(Request $request, Booking $booking, AuditService $audit)
    {
        abort_unless($request->hasValidSignature(), 403);

        if ($booking->schedule->departure_at->subHours(2)->lte(now())) {
            return back()->withErrors(['cancel' => 'Pembatalan hanya dapat diajukan minimal dua jam sebelum keberangkatan.']);
        }
        if ($booking->status === 'cancelled') {
            return back()->with('status', 'Booking sudah dibatalkan.');
        }

        $before = $booking->only(['status', 'cancelled_at']);
        $booking->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
        ]);

        BookingSeat::where('booking_id', $booking->id)->delete();

        $penalty = (int) round($booking->total_amount * 0.30);
        $confirmedPayments = $booking->payments()
            ->whereIn('status', ['paid', 'partially_paid'])
            ->sum('amount');
        $refundAmount = max(0, $confirmedPayments - $penalty);

        if ($refundAmount > 0) {
            Refund::create([
                'booking_id' => $booking->id,
                'payment_id' => $booking->payments()->latest()->value('id'),
                'amount' => $refundAmount,
                'reason' => 'Pembatalan pelanggan: potongan DP 30% dari total',
                'status' => 'pending',
            ]);
        }

        $audit->record($request, 'cancel_by_customer', 'booking', $booking->id, $before, $booking->fresh()->only(['status', 'cancelled_at']));

        return redirect()->route('search')->with('status', $refundAmount > 0
            ? 'Booking dibatalkan. Refund akan diproses.'
            : 'Booking dibatalkan tanpa refund sesuai kebijakan pembayaran.');
    }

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
        session(['booking_seat_ids' => $validated['seat_ids']]);
        session()->push('owned_bookings', $booking->id);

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

        if (! $this->demoMode()) {
            try {
                $notification = Notification::create([
                    'destination' => $booking->customer->whatsapp_number,
                    'type' => 'otp',
                    'template' => 'otp_javatekno',
                    'body' => 'Kode OTP Javatekno Anda: '.$code.'. Berlaku 5 menit.',
                    'status' => 'queued',
                ]);
                SendWhatsAppNotification::dispatch($notification);

                return back()->with('status', 'Kode OTP dikirim melalui WhatsApp.');
            } catch (\Throwable $exception) {
                return back()->withErrors(['otp' => 'OTP gagal dikirim. Silakan coba lagi.']);
            }
        }

        return back()->with('otp_code_demo', $code)
            ->with('status', 'Kode OTP dibuat untuk lingkungan development.');
    }

    public function verifyOtp(Request $request, Booking $booking, SeatHoldService $holds)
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
        $seatIds = session('booking_seat_ids', []);
        if ($booking->status === 'draft') {
            if ($seatIds === []) {
                return back()->withErrors(['otp' => 'Pilihan kursi tidak ditemukan. Ulangi pemesanan.']);
            }
            try {
                $booking = $holds->hold($booking, $seatIds);
            } catch (RuntimeException $exception) {
                return back()->withErrors(['otp' => $exception->getMessage()]);
            }
        }

        return back()->with('status', 'Nomor WhatsApp berhasil diverifikasi.');
    }

    public function pay(Request $request, Booking $booking, SeatHoldService $holds, MidtransPaymentService $midtrans)
    {
        $validated = $request->validate([
            'payment_type' => ['required', 'in:full,dp,cash'],
            'method' => ['required', 'in:gateway,cash'],
        ]);

        $booking->load('customer');
        if (! $booking->customer->whatsapp_verified_at) {
            return back()->withErrors(['otp' => 'Verifikasi WhatsApp sebelum melanjutkan pembayaran.']);
        }

        $departureIn24Hours = $booking->schedule->departure_at->lte(now()->addHours(24));
        if ($departureIn24Hours && $validated['payment_type'] === 'dp') {
            return back()->withErrors(['payment_type' => 'Booking kurang dari 24 jam sebelum keberangkatan wajib dibayar penuh.']);
        }

        $amount = $validated['payment_type'] === 'dp'
            ? (int) round($booking->total_amount * (float) config('javatekno.dp_percentage', 0.30))
            : $booking->total_amount;

        if ($amount <= 0) {
            abort(422, 'Nominal pembayaran tidak valid.');
        }

        $providerReference = $validated['method'] === 'gateway'
            ? 'JVK-PAY-'.$booking->id.'-'.Str::upper(Str::random(12))
            : null;

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'provider_reference' => $providerReference,
            'method' => $validated['method'],
            'payment_type' => $validated['payment_type'],
            'amount' => $amount,
            'status' => $validated['method'] === 'cash' ? 'pending' : 'pending',
        ]);

        if ($validated['payment_type'] === 'dp') {
            $booking->update([
                'dp_amount' => $amount,
                'dp_due_at' => $booking->schedule->departure_at->copy()->subHours(24),
            ]);
        }

        if ($validated['method'] === 'cash') {
            return back()->with('status', 'Instruksi tunai dibuat. Menunggu konfirmasi Super Admin.');
        }

        // Gateway hanya boleh dikonfirmasi oleh webhook bertanda tangan.
        if (! $this->demoMode()) {
            try {
                $snap = $midtrans->createTransaction($booking);
                $payment->update([
                    'provider_payload' => $snap,
                    'status' => 'pending',
                ]);

                return back()
                    ->with('snap_token', $snap['token'] ?? null)
                    ->with('snap_redirect_url', $snap['redirect_url'] ?? null)
                    ->with('status', 'Pembayaran dibuat. Menunggu konfirmasi dari Midtrans.');
            } catch (RuntimeException $exception) {
                return back()->withErrors([
                    'payment' => 'Payment gateway belum dikonfigurasi: '.$exception->getMessage(),
                ]);
            }
        }

        $paymentStatus = $validated['payment_type'] === 'dp' ? 'partially_paid' : 'paid';
        $payment->update(['status' => $paymentStatus, 'confirmed_at' => now()]);
        $holds->confirm($booking);
        Ticket::firstOrCreate(
            ['booking_id' => $booking->id],
            ['qr_token' => hash('sha256', Str::uuid()->toString()), 'status' => 'issued', 'issued_at' => now()]
        );
        $notification = Notification::create([
            'destination' => $booking->customer->whatsapp_number,
            'type' => 'ticket',
            'template' => 'ticket_javatekno',
            'body' => 'Tiket Javatekno Anda telah diterbitkan. Kode booking: '.$booking->booking_code.'.',
            'status' => 'queued',
        ]);
        SendWhatsAppNotification::dispatch($notification);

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
            'status' => $payment->payment_type === 'dp' ? 'partially_paid' : 'paid',
            'confirmed_by' => $request->user()->id,
            'confirmed_at' => now(),
        ]);

        $holds->confirm($booking);
        Ticket::firstOrCreate(
            ['booking_id' => $booking->id],
            ['qr_token' => hash('sha256', Str::uuid()->toString()), 'status' => 'issued', 'issued_at' => now()]
        );
        $notification = Notification::create([
            'destination' => $booking->customer->whatsapp_number,
            'type' => 'ticket',
            'template' => 'ticket_javatekno',
            'body' => 'Tiket Javatekno Anda telah diterbitkan. Kode booking: '.$booking->booking_code.'.',
            'status' => 'queued',
        ]);
        SendWhatsAppNotification::dispatch($notification);
        $audit->record($request, 'confirm_cash_payment', 'booking', $booking->id, $before, $booking->fresh()->only(['status', 'total_amount']));

        return back()->with('status', 'Pembayaran tunai dikonfirmasi dan tiket diterbitkan.');
    }

    public function paymentWebhook(Request $request, SeatHoldService $holds, MidtransPaymentService $midtrans)
    {
        if ($request->filled('signature_key')) {
            if (! $midtrans->verifySignature($request->all())) {
                abort(401, 'Signature Midtrans tidak valid.');
            }

            $transactionStatus = (string) $request->input('transaction_status');
            $fraudStatus = (string) $request->input('fraud_status');
            $status = match ($transactionStatus) {
                'capture' => $fraudStatus === 'challenge' ? 'pending' : 'paid',
                'settlement' => 'paid',
                'pending' => 'pending',
                'deny', 'cancel', 'expire', 'failure' => 'failed',
                default => 'pending',
            };

            $payload = [
                'event_id' => (string) ($request->input('transaction_id') ?: $request->input('order_id')),
                'provider_reference' => (string) $request->input('order_id'),
                'booking_code' => null,
                'status' => $status,
                'amount' => (int) $request->input('gross_amount'),
                'currency' => 'IDR',
            ];
        } else {
            $secret = (string) config('services.payment.webhook_secret');
            abort_if($secret === '', 503, 'Webhook pembayaran belum dikonfigurasi.');

            $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
            if (! hash_equals($expected, (string) $request->header('X-Signature'))) {
                abort(401, 'Signature webhook tidak valid.');
            }

            $payload = $request->validate([
                'event_id' => ['required', 'string', 'max:255'],
                'provider_reference' => ['required', 'string'],
                'booking_code' => ['nullable', 'string'],
                'status' => ['required', 'in:paid,failed,pending'],
                'amount' => ['required', 'integer', 'min:1'],
                'currency' => ['required', 'string', 'size:3'],
            ]);
        }

        if (strtoupper((string) ($payload['currency'] ?? 'IDR')) !== 'IDR') {
            abort(422, 'Mata uang pembayaran tidak didukung.');
        }

        if (strtoupper($payload['currency']) !== 'IDR') {
            abort(422, 'Mata uang pembayaran tidak didukung.');
        }

        return DB::transaction(function () use ($payload, $holds) {
            $payment = Payment::where('provider_reference', $payload['provider_reference'])->lockForUpdate()->first();
            if (! $payment && ! empty($payload['booking_code'])) {
                $booking = Booking::where('booking_code', $payload['booking_code'])->lockForUpdate()->first();
                $payment = $booking?->payments()->where('method', 'gateway')->latest()->lockForUpdate()->first();
            }
            if (! $payment) {
                abort(404, 'Referensi pembayaran tidak ditemukan.');
            }
            if ((int) $payload['amount'] !== (int) $payment->amount) {
                abort(422, 'Nominal pembayaran tidak sesuai.');
            }

            $existingEvent = PaymentEvent::where('provider_event_id', $payload['event_id'])->lockForUpdate()->first();
            if ($existingEvent) {
                return response()->json(['status' => 'ok', 'idempotent' => true]);
            }

            $paymentEvent = PaymentEvent::create([
                'payment_id' => $payment->id,
                'provider_event_id' => $payload['event_id'],
                'status' => $payload['status'],
                'amount' => $payload['amount'],
                'currency' => strtoupper($payload['currency']),
                'payload' => $payload,
            ]);

            $terminalStates = ['paid', 'partially_paid'];
            if (in_array($payment->status, $terminalStates, true)) {
                if ($payload['status'] !== 'paid') {
                    abort(409, 'Pembayaran yang sudah dikonfirmasi tidak dapat diturunkan statusnya.');
                }

                return response()->json(['status' => 'ok', 'idempotent' => true]);
            }

            $booking = $payment->booking()->lockForUpdate()->first();
            if ($payload['status'] === 'paid' && $booking->status === 'expired') {
                $payment->update([
                    'status' => 'refunding',
                    'provider_payload' => $payload,
                ]);
                Refund::create([
                    'booking_id' => $booking->id,
                    'payment_id' => $payment->id,
                    'amount' => $payment->amount,
                    'reason' => 'Pembayaran diterima setelah booking expired',
                    'status' => 'pending',
                ]);

                return response()->json(['status' => 'ok', 'refunded' => false, 'reason' => 'booking_expired']);
            }

            $paymentStatus = $payload['status'] === 'paid'
                ? ($payment->payment_type === 'dp' ? 'partially_paid' : 'paid')
                : $payload['status'];

            $payment->update([
                'status' => $paymentStatus,
                'provider_payload' => $payload,
                'confirmed_at' => $payload['status'] === 'paid' ? now() : null,
            ]);

            if ($payload['status'] === 'paid') {
                if ($booking->status === 'pending_payment') {
                    $holds->confirm($booking);
                }
                Ticket::firstOrCreate(
                    ['booking_id' => $payment->booking_id],
                    ['qr_token' => hash('sha256', Str::uuid()->toString()), 'status' => 'issued', 'issued_at' => now()]
                );
                $notification = Notification::create([
                    'destination' => $booking->customer->whatsapp_number,
                    'type' => 'ticket',
                    'template' => 'ticket_javatekno',
                    'body' => 'Tiket Javatekno Anda telah diterbitkan. Kode booking: '.$booking->booking_code.'.',
                    'status' => 'queued',
                ]);
                SendWhatsAppNotification::dispatch($notification);
            }

            return response()->json([
                'status' => 'ok',
                'event_id' => $paymentEvent->provider_event_id,
            ]);
        });
    }

    /** Simulasi OTP dan gateway, tidak pernah aktif di luar local/testing. */
    private function demoMode(): bool
    {
        return app()->environment('local', 'testing') && config('javatekno.demo_mode');
    }
}
