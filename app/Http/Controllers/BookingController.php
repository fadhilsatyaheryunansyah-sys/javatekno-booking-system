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
use App\Services\Booking\CancellationService;
use App\Services\Booking\PricingService;
use App\Services\Booking\SeatAvailability;
use App\Services\Booking\SeatHoldService;
use App\Services\Payment\ManualPaymentService;
use App\Services\Payment\MidtransPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class BookingController extends Controller
{
    public function cancel(Request $request, Booking $booking, AuditService $audit, CancellationService $cancellation)
    {
        abort_unless($request->routeIs('booking.cancel.own') || $request->hasValidSignature(), 403);

        if ($booking->status === 'cancelled') {
            return redirect()->route('search')->with('status', 'Booking sudah dibatalkan.');
        }
        if (! in_array($booking->status, CancellationService::CANCELLABLE, true)) {
            return back()->withErrors(['cancel' => 'Booking dengan status ini tidak dapat dibatalkan.']);
        }
        if ($cancellation->deadline($booking)->lte(now())) {
            return back()->withErrors(['cancel' => 'Pembatalan hanya dapat diajukan minimal dua jam sebelum keberangkatan.']);
        }

        $before = $booking->only(['status', 'cancelled_at']);
        try {
            $quote = $cancellation->cancel($booking);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['cancel' => $exception->getMessage()]);
        }

        $audit->record($request, 'cancel_by_customer', 'booking', $booking->id, $before, $booking->fresh()->only(['status', 'cancelled_at']));

        return redirect()->route('search')->with('status', $quote['refund'] > 0
            ? 'Booking dibatalkan. Refund Rp'.number_format($quote['refund'], 0, ',', '.').' akan diproses.'
            : 'Booking dibatalkan'.($quote['paid'] > 0 ? ' tanpa refund sesuai kebijakan pembayaran.' : '.'));
    }

    public function create(Schedule $schedule, int $vehicle): View
    {
        $schedule->load(['route.pickupPoints', 'vehicles.vehicleType', 'vehicles.seatLayoutTemplate.seats']);
        $vehicleModel = $schedule->vehicles()->with(['seatLayoutTemplate.seats'])->findOrFail($vehicle);

        $vehicleModel->load(['facilities', 'vehicleType']);

        return view('booking.create', [
            'schedule' => $schedule,
            'vehicle' => $vehicleModel,
            'takenSeatIds' => app(SeatAvailability::class)->takenSeatIds($schedule, $vehicleModel),
            'bookedSeatIds' => app(SeatAvailability::class)->bookedSeatIds($schedule, $vehicleModel),
            'pricePerSeat' => app(PricingService::class)->tariff($schedule->route, $vehicleModel->vehicle_type_id)?->price_per_seat,
        ]);
    }

    public function store(Request $request, Schedule $schedule, SeatHoldService $holds)
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'website' => ['prohibited'],
            'captcha' => [config('javatekno.captcha') ? 'required' : 'nullable', function (string $attribute, mixed $value, \Closure $fail) {
                if (config('javatekno.captcha') && ! \App\Support\Captcha::passes($value)) {
                    $fail('Jawaban verifikasi salah. Silakan jawab pertanyaan yang baru.');
                }
            }],
            'customer_name' => ['required', 'string', 'max:120'],
            'whatsapp_number' => ['required', 'string', 'max:30'],
            'pickup_point_id' => ['nullable', 'integer', 'exists:pickup_points,id'],
            'seat_ids' => ['required', 'array', 'min:1'],
            'seat_ids.*' => ['required', 'integer', 'exists:seats,id'],
            'id_number' => ['required', 'digits:16'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'pickup_address' => ['nullable', 'string', 'max:255'],
            'dropoff_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'id_number.digits' => 'Nomor KTP harus 16 digit angka.',
            'contact_email.email' => 'Format email tidak valid.',
        ]);

        $customer = Customer::firstOrCreate(
            ['whatsapp_number' => $validated['whatsapp_number']],
            ['name' => $validated['customer_name']]
        );
        $customer->update(['name' => $validated['customer_name']]);

        $vehicle = $schedule->vehicles()->findOrFail($validated['vehicle_id']);

        $conflict = array_intersect(array_map('intval', $validated['seat_ids']), app(SeatAvailability::class)->takenSeatIds($schedule, $vehicle));
        if ($conflict !== []) {
            return back()->withInput()->withErrors(['seat_ids' => 'Kursi yang Anda pilih baru saja dipesan orang lain. Silakan pilih kursi lain.']);
        }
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
            'pickup_address' => $validated['pickup_address'] ?? null,
            'dropoff_address' => $validated['dropoff_address'] ?? null,
            'id_number' => $validated['id_number'],
            'contact_email' => $validated['contact_email'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'service_type' => $schedule->route->service_type,
            'status' => 'draft',
            'total_amount' => $tariff->price_per_seat * count($validated['seat_ids']),
        ]);
        session(['booking_seat_ids' => $validated['seat_ids']]);
        session()->push('owned_bookings', $booking->id);

        return redirect()->route('booking.payment', $booking);
    }

    public function payment(Booking $booking, SeatHoldService $holds, MidtransPaymentService $midtrans): View
    {
        // Tanpa hosting publik, webhook tidak sampai: status ditanyakan langsung ke Midtrans.
        $pending = $booking->payments()->where('method', 'gateway')->where('status', 'pending')->get();
        foreach ($this->demoMode() ? [] : $pending as $payment) {
            try {
                $status = $midtrans->status($payment->provider_reference);
                if ($status) {
                    $this->applyPayment($midtrans->toPayload($status), $holds);
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
        $booking->refresh();

        abort_unless(in_array($booking->status, ['draft', 'pending_payment', 'confirmed', 'cancelled', 'expired', 'completed'], true), 404);

        $active = in_array($booking->status, ['pending_payment', 'confirmed'], true);
        $booking->load(['customer', 'schedule.route', 'vehicle']);
        $cancellation = app(CancellationService::class);

        return view('booking.payment', [
            'booking' => $booking,
            'waiting' => $active ? $booking->payments()->where('method', 'gateway')->where('status', 'pending')->latest('id')->first() : null,
            'manualPending' => $active ? $booking->payments()->whereIn('method', ['cash', 'transfer'])->whereIn('status', ManualPaymentService::OPEN_STATUSES)->latest('id')->first() : null,
            'payments' => $booking->payments()->latest('id')->get(),
            'seatCodes' => $booking->seats()->with('seat')->get()->pluck('seat.seat_code')->filter()->values(),
            'bank' => config('javatekno.bank'),
            'remaining' => $booking->status === 'confirmed' ? $booking->remainingAmount() : 0,
            'paid' => $booking->paidAmount(),
            'canCancel' => $cancellation->canCancel($booking),
            'cancelDeadline' => $cancellation->deadline($booking),
            'quote' => $cancellation->quote($booking),
        ]);
    }

    public function requestOtp(Request $request, Booking $booking)
    {
        $request->validate(['whatsapp_number' => ['required', 'string']]);
        abort_unless($request->string('whatsapp_number')->toString() === $booking->customer->whatsapp_number, 422);

        $last = WhatsAppOtp::where('whatsapp_number', $booking->customer->whatsapp_number)->latest('created_at')->first();
        if ($last && $last->created_at->gt(now()->subSeconds(60))) {
            $wait = max(1, (int) ceil(60 - $last->created_at->diffInSeconds(now(), true)));

            return back()->withErrors(['otp' => "Kode OTP baru saja dikirim. Tunggu {$wait} detik sebelum meminta lagi."]);
        }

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
            'method' => ['required', 'in:gateway,transfer,cash'],
        ]);

        $booking->load('customer');
        // pending_payment hanya tercapai setelah OTP booking ini diverifikasi dan kursi ditahan.
        if ($booking->status !== 'pending_payment') {
            return back()->withErrors(['otp' => 'Verifikasi WhatsApp sebelum melanjutkan pembayaran.']);
        }

        $departureIn24Hours = $booking->schedule->departure_at->lte(now()->addHours(24));
        if ($departureIn24Hours && $validated['payment_type'] === 'dp') {
            return back()->withErrors(['payment_type' => 'Booking kurang dari 24 jam sebelum keberangkatan wajib dibayar penuh.']);
        }

        if ($validated['payment_type'] === 'cash') {
            $validated = ['payment_type' => 'full', 'method' => 'cash'];
        }

        $amount = $validated['payment_type'] === 'dp'
            ? (int) round($booking->total_amount * (float) config('javatekno.dp_percentage', 0.30))
            : $booking->total_amount;

        if ($amount <= 0) {
            abort(422, 'Nominal pembayaran tidak valid.');
        }

        $existingManual = $booking->payments()->whereIn('method', ['cash', 'transfer'])->whereIn('status', ManualPaymentService::OPEN_STATUSES)->latest('id')->first();
        if ($existingManual) {
            if ($existingManual->status === 'awaiting_verification') {
                return back()->withErrors(['payment' => 'Bukti transfer sedang diverifikasi admin. Metode pembayaran tidak dapat diganti.']);
            }
            if ($existingManual->method === $validated['method'] && $existingManual->payment_type === $validated['payment_type']) {
                return back()->with('status', 'Pembayaran ini sudah dibuat. Lihat instruksinya di bawah.');
            }
            $existingManual->update(['status' => 'failed']);
        }

        if ($validated['method'] === 'gateway' && ! $this->demoMode()) {
            $reuse = $this->reusableGatewayPayment($booking, $validated['payment_type'], $amount, $midtrans, $holds);
            if ($booking->fresh()->status === 'confirmed') {
                return redirect()->route('booking.payment', $booking);
            }
            if ($reuse) {
                return back()
                    ->with('snap_redirect_url', $reuse->provider_payload['redirect_url'])
                    ->with('status', 'Melanjutkan transaksi pembayaran yang sudah dibuat.');
            }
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

        if ($validated['method'] === 'transfer') {
            $holds->extend($booking, now()->addHours((int) config('javatekno.transfer_hold_hours', 12)));

            return back()->with('status', 'Instruksi transfer dibuat. Transfer sesuai nominal, lalu unggah bukti pembayaran.');
        }

        // Gateway hanya boleh dikonfirmasi oleh webhook bertanda tangan.
        if (! $this->demoMode()) {
            return $this->startGatewayTransaction($booking, $payment, $midtrans);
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

    public function settle(Request $request, Booking $booking, SeatHoldService $holds, MidtransPaymentService $midtrans)
    {
        $validated = $request->validate(['method' => ['required', 'in:gateway,transfer,cash']]);
        $booking->load('customer', 'schedule');

        if ($booking->status !== 'confirmed') {
            return back()->withErrors(['settle' => 'Pelunasan hanya untuk booking yang sudah terkonfirmasi.']);
        }
        $remaining = $booking->remainingAmount();
        if ($remaining <= 0) {
            return back()->with('status', 'Booking ini sudah lunas.');
        }
        if ($booking->schedule->departure_at->lte(now()) || ($booking->dp_due_at && $booking->dp_due_at->lte(now()))) {
            return back()->withErrors(['settle' => 'Batas waktu pelunasan sudah lewat.']);
        }

        if (in_array($validated['method'], ['cash', 'transfer'], true)) {
            $existing = $booking->payments()->whereIn('method', ['cash', 'transfer'])->whereIn('status', ManualPaymentService::OPEN_STATUSES)->latest('id')->first();
            if ($existing) {
                if ($existing->status === 'awaiting_verification') {
                    return back()->with('status', 'Bukti transfer pelunasan sedang diverifikasi admin.');
                }
                if ($existing->method === $validated['method']) {
                    return back()->with('status', 'Instruksi pelunasan sudah dibuat. Lihat petunjuknya di bawah.');
                }
                $existing->update(['status' => 'failed']);
            }
            Payment::create([
                'booking_id' => $booking->id,
                'method' => $validated['method'],
                'payment_type' => 'settlement',
                'amount' => $remaining,
                'status' => 'pending',
            ]);

            return back()->with('status', $validated['method'] === 'cash'
                ? 'Instruksi pelunasan tunai dibuat. Menunggu konfirmasi Super Admin.'
                : 'Instruksi pelunasan transfer dibuat. Transfer sesuai nominal, lalu unggah bukti pembayaran.');
        }

        if (! $this->demoMode()) {
            $reuse = $this->reusableGatewayPayment($booking, 'settlement', $remaining, $midtrans, $holds);
            if ($booking->remainingAmount() <= 0) {
                return redirect()->route('booking.payment', $booking)->with('status', 'Pelunasan diterima.');
            }
            if ($reuse) {
                return back()
                    ->with('snap_redirect_url', $reuse->provider_payload['redirect_url'])
                    ->with('status', 'Melanjutkan transaksi pelunasan yang sudah dibuat.');
            }
        }

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'provider_reference' => 'JVK-PAY-'.$booking->id.'-'.Str::upper(Str::random(12)),
            'method' => 'gateway',
            'payment_type' => 'settlement',
            'amount' => $remaining,
            'status' => 'pending',
        ]);

        if (! $this->demoMode()) {
            return $this->startGatewayTransaction($booking, $payment, $midtrans);
        }

        $payment->update(['status' => 'paid', 'confirmed_at' => now()]);
        $this->completeSettlement($booking, $payment);

        return back()->with('status', 'Pelunasan dikonfirmasi (mode demo).');
    }

    private function startGatewayTransaction(Booking $booking, Payment $payment, MidtransPaymentService $midtrans)
    {
        try {
            $snap = $midtrans->createTransaction($booking, $payment);
            $payment->update(['provider_payload' => $snap, 'status' => 'pending']);

            return back()
                ->with('snap_token', $snap['token'] ?? null)
                ->with('snap_redirect_url', $snap['redirect_url'] ?? null)
                ->with('status', 'Pembayaran dibuat. Menunggu konfirmasi dari Midtrans.');
        } catch (\Throwable $exception) {
            report($exception);
            $payment->update(['status' => 'failed']);
            $message = match (true) {
                $exception instanceof \Illuminate\Http\Client\ConnectionException => 'Tidak dapat terhubung ke Midtrans. Periksa koneksi internet, lalu coba lagi.',
                $exception instanceof RuntimeException && str_contains($exception->getMessage(), 'belum dikonfigurasi') => 'Payment gateway belum dikonfigurasi. Hubungi admin.',
                default => 'Midtrans menolak transaksi. Coba lagi beberapa saat atau hubungi admin.',
            };

            return back()->withErrors(['payment' => $message]);
        }
    }

    private function completeSettlement(Booking $booking, Payment $payment): void
    {
        app(ManualPaymentService::class)->completeSettlement($booking, $payment);
    }

    public function confirmCash(Request $request, Booking $booking, ManualPaymentService $manual, AuditService $audit)
    {
        $before = $booking->only(['status', 'total_amount']);
        $validated = $request->validate(['amount' => ['required', 'integer', 'min:1']]);

        $payment = $booking->payments()->where('method', 'cash')->where('status', 'pending')->latest('id')->first();
        if (! $payment) {
            return back()->withErrors(['cash' => 'Tidak ada pembayaran tunai yang menunggu konfirmasi untuk booking ini.']);
        }
        if ((int) $validated['amount'] !== (int) $payment->amount) {
            return back()->withErrors(['cash' => 'Nominal harus sama dengan tagihan: Rp'.number_format($payment->amount, 0, ',', '.').'.']);
        }

        try {
            $result = $manual->confirm($payment, $request->user());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['cash' => $exception->getMessage()]);
        }

        $audit->record($request, 'confirm_cash_payment', 'booking', $booking->id, $before, $booking->fresh()->only(['status', 'total_amount']));

        return back()->with('status', $result === 'settlement'
            ? 'Pelunasan tunai dikonfirmasi.'
            : 'Pembayaran tunai dikonfirmasi dan tiket diterbitkan.');
    }

    public function uploadProof(Request $request, Booking $booking, Payment $payment, ManualPaymentService $manual)
    {
        abort_unless($payment->booking_id === $booking->id && $payment->method === 'transfer', 404);
        if (! in_array($payment->status, ['pending', 'rejected', 'awaiting_verification'], true)
            || ! in_array($booking->status, ['pending_payment', 'confirmed'], true)) {
            return back()->withErrors(['proof' => 'Pembayaran ini sudah diproses atau booking tidak aktif.']);
        }

        $request->validate(
            ['proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096']],
            ['proof.mimes' => 'Bukti harus berupa gambar (JPG, PNG, WEBP) atau PDF.', 'proof.max' => 'Ukuran bukti maksimal 4 MB.']
        );

        $manual->storeProof($payment, $request->file('proof'));

        return back()->with('status', 'Bukti pembayaran terkirim. Admin akan memverifikasi, Anda akan diberi tahu lewat WhatsApp.');
    }

    public function paymentWebhook(Request $request, SeatHoldService $holds, MidtransPaymentService $midtrans)
    {
        if ($request->filled('signature_key')) {
            if (! $midtrans->verifySignature($request->all())) {
                abort(401, 'Signature Midtrans tidak valid.');
            }

            $transactionStatus = (string) $request->input('transaction_status');
            $fraudStatus = (string) $request->input('fraud_status');
            $payload = $midtrans->toPayload($request->all());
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

        return $this->applyPayment($payload, $holds);
    }

    /** Payment gateway yang masih bisa dilanjutkan, agar klik berulang tidak membuat transaksi baru. */
    private function reusableGatewayPayment(Booking $booking, string $type, int $amount, MidtransPaymentService $midtrans, SeatHoldService $holds): ?Payment
    {
        $payment = $booking->payments()
            ->where('method', 'gateway')->where('status', 'pending')
            ->where('payment_type', $type)->where('amount', $amount)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->latest('id')->first();

        if (! $payment || empty($payment->provider_payload['redirect_url'])) {
            return null;
        }

        try {
            $status = $midtrans->status($payment->provider_reference);
            if ($status) {
                $payload = $midtrans->toPayload($status);
                if ($payload['status'] !== 'pending') {
                    $this->applyPayment($payload, $holds);

                    return null;
                }
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        return $payment;
    }

    private function applyPayment(array $payload, SeatHoldService $holds)
    {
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
            if ($payload['status'] === 'paid' && in_array($booking->status, ['expired', 'cancelled'], true)) {
                $payment->update([
                    'status' => 'refunding',
                    'provider_payload' => $payload,
                ]);
                Refund::create([
                    'booking_id' => $booking->id,
                    'payment_id' => $payment->id,
                    'amount' => $payment->amount,
                    'reason' => 'Pembayaran diterima setelah booking '.($booking->status === 'cancelled' ? 'dibatalkan' : 'expired'),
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

            if ($payload['status'] === 'paid' && $payment->payment_type === 'settlement') {
                $this->completeSettlement($booking, $payment);
            } elseif ($payload['status'] === 'paid') {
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
