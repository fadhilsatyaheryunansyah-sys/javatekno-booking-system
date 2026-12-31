@extends('layouts.customer')
@section('title', 'Tiket '.$booking->booking_code.' - Javatekno')
@section('content')
@php
    $money = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
    $schedule = $booking->schedule;
@endphp
<style>@media print { header, footer, .no-print { display: none !important; } body { background: #fff !important; } .ticket-card { box-shadow: none !important; border: 1px solid #000 !important; } }</style>
<section class="mx-auto max-w-3xl px-4 py-8 lg:py-12">
    <div class="no-print mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('booking.payment', $booking) }}" class="text-sm font-medium text-[#5A6475]">← Kembali ke status pemesanan</a>
        <div class="flex gap-3">
            <button type="button" onclick="window.print()" class="primary-button">Cetak / simpan PDF</button>
            <a href="{{ route('booking.invoice', $booking) }}" class="secondary-button">Invoice</a>
        </div>
    </div>

    <article class="ticket-card surface overflow-hidden rounded-2xl">
        <header class="flex flex-wrap items-center justify-between gap-3 bg-[#1257E3] px-6 py-5 text-white">
            <div>
                <p class="text-xs font-medium text-[#EDF4FF]">JAVATEKNO · E-TIKET</p>
                <h1 class="mt-1 text-2xl font-medium">{{ $schedule->route->name }}</h1>
            </div>
            <span class="rounded-full bg-white/20 px-3 py-1 text-sm font-medium">{{ $remaining > 0 ? 'Belum lunas' : 'Lunas' }}</span>
        </header>

        <div class="grid gap-6 p-6 md:grid-cols-[minmax(0,1fr)_220px]">
            <dl class="grid grid-cols-2 gap-x-5 gap-y-4 text-sm">
                <div class="col-span-2"><dt class="text-[#5A6475]">Kode booking</dt><dd class="font-mono text-2xl font-semibold">{{ $booking->booking_code }}</dd></div>
                <div><dt class="text-[#5A6475]">Penumpang</dt><dd class="font-semibold">{{ $booking->customer->name }}</dd></div>
                <div><dt class="text-[#5A6475]">Kursi</dt><dd class="font-semibold">{{ $booking->seats->pluck('seat.seat_code')->filter()->join(', ') ?: '-' }}</dd></div>
                <div><dt class="text-[#5A6475]">Berangkat</dt><dd class="font-semibold">{{ $schedule->departure_at->timezone('Asia/Jakarta')->translatedFormat('l, d M Y') }}</dd></div>
                <div><dt class="text-[#5A6475]">Jam</dt><dd class="font-semibold">{{ $schedule->departure_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</dd></div>
                <div><dt class="text-[#5A6475]">Kendaraan</dt><dd class="font-semibold">{{ $booking->vehicle->name }}</dd></div>
                <div><dt class="text-[#5A6475]">Rute</dt><dd class="font-semibold">{{ $schedule->route->origin }} → {{ $schedule->route->destination }}</dd></div>
                @if ($booking->pickupPoint)
                    <div class="col-span-2">
                        <dt class="text-[#5A6475]">Titik jemput</dt>
                        <dd class="font-semibold">{{ $booking->pickupPoint->name }}@if ($booking->pickupPoint->address) · {{ $booking->pickupPoint->address }}@endif</dd>
                        <a class="no-print text-sm underline" target="_blank" rel="noopener" href="https://www.google.com/maps?q={{ $booking->pickupPoint->latitude }},{{ $booking->pickupPoint->longitude }}">Buka di Google Maps</a>
                    </div>
                @endif
                @if ($booking->dropoff_address)
                    <div class="col-span-2"><dt class="text-[#5A6475]">Alamat tujuan</dt><dd class="font-semibold">{{ $booking->dropoff_address }}</dd></div>
                @endif
            </dl>
            <div class="text-center">
                <div class="mx-auto w-48 rounded-xl border border-[#dedfd7] bg-white p-2" aria-label="QR code tiket">{!! $qr !!}</div>
                <p class="mt-2 text-xs text-[#5A6475]">Tunjukkan QR ini ke petugas saat check-in.</p>
            </div>
        </div>

        <footer class="border-t border-dashed border-[#c9ccd3] px-6 py-4 text-sm text-[#5A6475]">
            @if ($remaining > 0)
                <p class="font-medium text-[#C5221F]">Sisa pembayaran {{ $money($remaining) }} harus dilunasi sebelum check-in.</p>
            @endif
            <p>Check-in dibuka 30 menit sebelum keberangkatan. Bawa KTP sesuai data pemesanan.</p>
        </footer>
    </article>
</section>
@endsection
