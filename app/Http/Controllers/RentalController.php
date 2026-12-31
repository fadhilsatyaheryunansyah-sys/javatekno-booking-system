<?php

namespace App\Http\Controllers;

use App\Models\Rental;
use App\Models\Vehicle;
use App\Support\Captcha;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RentalController extends Controller
{
    public function index()
    {
        return view('rental.index', [
            'vehicles' => Vehicle::whereNotNull('rental_price_per_day')->where('status', 'available')->orderBy('name')->get(),
        ]);
    }

    public function create(Vehicle $vehicle)
    {
        abort_unless($vehicle->rental_price_per_day && $vehicle->status === 'available', 404);

        return view('rental.create', compact('vehicle'));
    }

    public function store(Request $request, Vehicle $vehicle)
    {
        abort_unless($vehicle->rental_price_per_day && $vehicle->status === 'available', 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'whatsapp_number' => ['required', 'regex:/^(\+?62|0)8[0-9]{7,12}$/'],
            'id_number' => ['required', 'digits:16'],
            'license_number' => ['required', 'digits_between:12,16'],
            'email' => ['nullable', 'email'],
            'start_at' => ['required', 'date'],
            'days' => ['required', 'integer', 'between:1,30'],
            'delivery_address' => ['nullable', 'string', 'max:255'],
            'website' => ['prohibited'],
        ]);
        if (config('javatekno.captcha') && ! Captcha::passes($request->input('captcha'))) {
            throw ValidationException::withMessages(['captcha' => 'Jawaban verifikasi salah.']);
        }
        unset($data['website']); // field jebakan bot, bukan kolom database
        $start = CarbonImmutable::parse($data['start_at'], 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        if ($start->isPast()) {
            throw ValidationException::withMessages(['start_at' => 'Waktu mulai harus setelah sekarang.']);
        }
        $end = $start->addDays((int) $data['days']);

        $rental = DB::transaction(function () use ($data, $vehicle, $start, $end) {
            // Kunci baris mobil agar dua pemesanan bersamaan diperiksa bergantian.
            $car = Vehicle::whereKey($vehicle->id)->lockForUpdate()->firstOrFail();
            $onTrip = DB::table('schedule_vehicles')->join('schedules', 'schedules.id', '=', 'schedule_vehicles.schedule_id')
                ->where('schedule_vehicles.vehicle_id', $car->id)->whereNull('schedules.deleted_at')
                ->whereNotIn('schedules.status', ['completed', 'cancelled'])
                ->where('departure_at', '<', $end)->where('departure_at', '>', $start->subDay())->exists();
            if ($onTrip || Rental::where('vehicle_id', $car->id)->blocking($start, $end)->exists()) {
                throw ValidationException::withMessages(['start_at' => 'Mobil sudah terpakai pada tanggal tersebut.']);
            }

            return Rental::create(array_merge($data, [
                'code' => 'RNT-'.strtoupper(Str::random(8)),
                'vehicle_id' => $car->id,
                'start_at' => $start,
                'end_at' => $end,
                'total' => $car->rental_price_per_day * $data['days'],
                'expires_at' => now()->addHours(2),
            ]));
        });
        session()->push('rentals', $rental->id);

        return redirect()->route('rental.show', $rental);
    }

    public function lookup(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string'], 'whatsapp_number' => ['required', 'string']]);
        $normal = fn ($n) => preg_replace('/^0/', '62', preg_replace('/\D/', '', $n));
        $rental = Rental::where('code', strtoupper(trim($data['code'])))->first();
        if (! $rental || $normal($rental->whatsapp_number) !== $normal($data['whatsapp_number'])) {
            throw ValidationException::withMessages(['code' => 'Data sewa tidak ditemukan.']);
        }
        session()->push('rentals', $rental->id);

        return redirect()->route('rental.show', $rental);
    }

    public function show(Rental $rental)
    {
        $this->own($rental);
        // Web lokal tidak menerima notifikasi Midtrans, jadi status ditanyakan saat halaman dibuka.
        if ($rental->status === 'pending_payment' && $rental->order_id) {
            try {
                $data = Http::withBasicAuth((string) config('services.payment.midtrans.server_key'), '')->acceptJson()->timeout(10)
                    ->get($this->midtrans('api', '/v2/'.$rental->order_id.'/status'))->json();
                $paid = in_array($data['transaction_status'] ?? '', ['settlement', 'capture'], true)
                    && ($data['fraud_status'] ?? 'accept') === 'accept' && (int) $data['gross_amount'] === (int) $rental->total;
                if ($paid && Rental::whereKey($rental->id)->where('status', 'pending_payment')->update(['status' => 'confirmed', 'paid_at' => now()])) {
                    $rental->refresh()->notifyCustomer('pembayaran diterima, sewa terkonfirmasi.');
                }
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                report($e);
                session()->now('warning', 'Status pembayaran belum bisa dicek. Muat ulang sebentar lagi.');
            }
        }

        return view('rental.show', compact('rental'));
    }

    public function pay(Rental $rental)
    {
        $this->payable($rental);
        if ($rental->payment_url) {
            return redirect()->away($rental->payment_url);
        }
        $orderId = $rental->code.'-'.strtoupper(Str::random(4));
        try {
            $response = Http::withBasicAuth((string) config('services.payment.midtrans.server_key'), '')->acceptJson()
                ->post($this->midtrans('app', '/snap/v1/transactions'), [
                    'transaction_details' => ['order_id' => $orderId, 'gross_amount' => (int) $rental->total],
                    'customer_details' => ['first_name' => $rental->name, 'phone' => $rental->whatsapp_number],
                    'expiry' => ['unit' => 'minutes', 'duration' => max(1, (int) now()->diffInMinutes($rental->expires_at))],
                    'callbacks' => ['finish' => route('rental.show', $rental)],
                ]);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            report($e);

            return back()->withErrors(['pay' => 'Tidak dapat terhubung ke Midtrans.']);
        }
        if (! $response->successful() || ! $response->json('redirect_url')) {
            return back()->withErrors(['pay' => 'Midtrans menolak transaksi. Periksa key di .env.']);
        }
        $rental->update(['order_id' => $orderId, 'payment_url' => $response->json('redirect_url')]);

        return redirect()->away($rental->payment_url);
    }

    public function proof(Request $request, Rental $rental)
    {
        $this->payable($rental);
        $file = $request->validate(['proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:3072']])['proof'];
        $rental->update(['proof_path' => $file->store('proofs', 'local'), 'status' => 'awaiting_verification']);
        $rental->notifyCustomer('bukti transfer diterima, menunggu verifikasi admin.');

        return back();
    }

    public function cancel(Rental $rental)
    {
        $this->own($rental);
        abort_unless($rental->status === 'pending_payment', 422);
        $rental->update(['status' => 'cancelled']);

        return back();
    }

    private function own(Rental $rental): void
    {
        abort_unless(in_array($rental->id, session('rentals', []), true), 403);
    }

    private function payable(Rental $rental): void
    {
        $this->own($rental);
        abort_unless($rental->status === 'pending_payment' && $rental->expires_at->isFuture(), 422, 'Batas pembayaran sudah lewat.');
    }

    private function midtrans(string $host, string $path): string
    {
        $sandbox = config('services.payment.midtrans.is_production') ? '' : '.sandbox';

        return "https://$host$sandbox.midtrans.com$path";
    }
}
