@extends('layouts.admin')
@section('title', 'Validasi Tiket')
@section('content')
<div class="mb-7 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-sm font-bold text-[#66736f]">Pintu keberangkatan</p>
        <h1 class="page-heading mt-2">Validasi Tiket</h1>
    </div>
    <a href="{{ route('admin.check-in.history') }}" class="secondary-button">Riwayat pemindaian</a>
</div>

@if ($code !== '')
    @php($booking = $ticket?->booking)
    <div class="surface mb-6 max-w-2xl rounded-xl p-6">
        <p class="text-2xl font-black {{ $problem ? 'text-red-700' : 'text-green-700' }}">{{ $problem ? 'TIDAK VALID' : 'VALID' }}</p>
        @if ($problem)<p class="mt-1">{{ $problem }}</p>@endif
        @if ($booking)
            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                @foreach ([
                    'Nomor booking' => $booking->booking_code,
                    'Penumpang' => $booking->customer->name,
                    'Rute' => $booking->schedule->route->origin.' → '.$booking->schedule->route->destination,
                    'Berangkat' => $booking->schedule->departure_at->format('d/m/Y H:i'),
                    'Kendaraan' => $booking->vehicle->name,
                    'Kursi' => $booking->seats->pluck('seat.seat_code')->filter()->join(', ') ?: '-',
                    'Sisa pembayaran' => $booking->remainingAmount() > 0 ? 'Rp'.number_format($booking->remainingAmount(), 0, ',', '.') : 'Lunas',
                ] as $label => $value)
                    <div><dt class="text-[#66736f]">{{ $label }}</dt><dd class="font-bold">{{ $value }}</dd></div>
                @endforeach
            </dl>
        @endif
        @unless ($problem)
            <form method="post" action="{{ route('admin.check-in.verify') }}" class="mt-5">
                @csrf
                <input type="hidden" name="booking_code" value="{{ $booking->booking_code }}">
                <button class="primary-button">Konfirmasi check-in</button>
            </form>
        @endunless
    </div>
@endif

<div class="surface max-w-2xl rounded-xl p-6" data-scanner>
    <p class="text-sm font-bold">Status kamera: <span data-status>mati</span></p>
    <p class="mt-1 text-sm text-[#66736f]">Arahkan QR pada e-ticket ke tengah kotak kamera.</p>
    <div id="qr-reader" class="mt-4 w-full max-w-sm"></div>
    <div class="mt-4 flex gap-3">
        <button type="button" class="primary-button" data-start>Mulai scan</button>
        <button type="button" class="secondary-button" data-stop disabled>Berhenti</button>
    </div>
    <form method="get" action="{{ route('admin.check-in.index') }}" class="mt-6 border-t border-[#E7EAF0] pt-5" data-manual>
        <label class="block text-sm font-bold">Kode booking atau token (jika kamera tidak tersedia)
            <input name="code" required maxlength="64" class="admin-field" placeholder="JVK-2026-1001">
        </label>
        <button class="secondary-button mt-3">Periksa tiket</button>
    </form>
</div>
@endsection
