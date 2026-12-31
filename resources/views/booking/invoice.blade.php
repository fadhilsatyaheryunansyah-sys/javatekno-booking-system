@extends('layouts.customer')
@section('title', 'Invoice '.$booking->booking_code.' - Javatekno')
@section('content')
@php
    $money = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
    $schedule = $booking->schedule;
    $codes = $booking->seats->pluck('seat.seat_code')->filter()->values();
    $qty = max(1, $codes->count());
    $unit = (int) round($booking->total_amount / $qty);
    $label = $remaining <= 0 && $paid > 0 ? 'LUNAS' : ($paid > 0 ? 'DP DITERIMA' : 'BELUM DIBAYAR');
    $color = $remaining <= 0 && $paid > 0 ? 'bg-[#DFF5E4] text-[#176B39]' : ($paid > 0 ? 'bg-[#FFF1D6] text-[#8A5A00]' : 'bg-[#FDE7E5] text-[#C5221F]');
@endphp
<style>@media print { header, footer, .no-print { display: none !important; } body { background: #fff !important; } .invoice-card { box-shadow: none !important; border: none !important; } }</style>
<section class="mx-auto max-w-3xl px-4 py-8 lg:py-12">
    <div class="no-print mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('booking.payment', $booking) }}" class="text-sm font-medium text-[#5A6475]">← Kembali ke status pemesanan</a>
        <button type="button" onclick="window.print()" class="primary-button">Cetak / simpan PDF</button>
    </div>

    <article class="invoice-card surface rounded-2xl p-6 lg:p-8">
        <header class="flex flex-wrap items-start justify-between gap-4 border-b border-[#e4e5dc] pb-5">
            <div>
                <p class="text-xs font-medium text-[#5A6475]">JAVATEKNO · INVOICE</p>
                <h1 class="mt-1 font-mono text-2xl font-semibold">INV-{{ $booking->booking_code }}</h1>
                <p class="mt-1 text-sm text-[#5A6475]">Diterbitkan {{ $booking->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>
            </div>
            <span class="rounded-full px-4 py-1.5 text-sm font-semibold {{ $color }}">{{ $label }}</span>
        </header>

        <div class="grid gap-5 border-b border-[#e4e5dc] py-5 text-sm sm:grid-cols-2">
            <div>
                <p class="text-[#5A6475]">Ditagihkan kepada</p>
                <p class="mt-1 font-semibold">{{ $booking->customer->name }}</p>
                <p>{{ $booking->customer->whatsapp_number }}</p>
                @if ($booking->contact_email)<p>{{ $booking->contact_email }}</p>@endif
            </div>
            <div>
                <p class="text-[#5A6475]">Perjalanan</p>
                <p class="mt-1 font-semibold">{{ $schedule->route->name }}</p>
                <p>{{ $schedule->departure_at->timezone('Asia/Jakarta')->translatedFormat('l, d M Y · H:i') }} WIB</p>
            </div>
        </div>

        <table class="mt-5 w-full text-left text-sm">
            <thead class="text-xs text-[#5A6475]"><tr><th class="py-2 font-medium">Deskripsi</th><th class="py-2 text-right font-medium">Jml</th><th class="py-2 text-right font-medium">Harga</th><th class="py-2 text-right font-medium">Subtotal</th></tr></thead>
            <tbody>
                <tr class="border-t border-[#e4e5dc]">
                    <td class="py-3">Tiket {{ $schedule->route->name }} · {{ $booking->vehicle->name }}@if ($codes->isNotEmpty())<br><span class="text-xs text-[#5A6475]">Kursi {{ $codes->join(', ') }}</span>@endif</td>
                    <td class="py-3 text-right">{{ $qty }}</td>
                    <td class="py-3 text-right">{{ $money($unit) }}</td>
                    <td class="py-3 text-right">{{ $money($booking->total_amount) }}</td>
                </tr>
            </tbody>
        </table>

        <dl class="ml-auto mt-4 max-w-xs space-y-1.5 text-sm">
            <div class="flex justify-between text-lg font-semibold"><dt>Total</dt><dd>{{ $money($booking->total_amount) }}</dd></div>
            <div class="flex justify-between"><dt class="text-[#5A6475]">Terbayar</dt><dd>{{ $money($paid) }}</dd></div>
            <div class="flex justify-between font-semibold"><dt>Sisa tagihan</dt><dd class="{{ $remaining > 0 ? 'text-[#C5221F]' : 'text-[#176B39]' }}">{{ $money($remaining) }}</dd></div>
        </dl>

        @if ($payments->isNotEmpty())
            <h2 class="mt-8 text-base font-medium">Rincian pembayaran</h2>
            <table class="mt-2 w-full text-left text-sm">
                <thead class="text-xs text-[#5A6475]"><tr><th class="py-2 font-medium">Tanggal</th><th class="py-2 font-medium">Jenis</th><th class="py-2 font-medium">Metode</th><th class="py-2 text-right font-medium">Jumlah</th><th class="py-2 text-right font-medium">Status</th></tr></thead>
                <tbody>
                    @foreach ($payments as $payment)
                        <tr class="border-t border-[#e4e5dc]">
                            <td class="py-2">{{ ($payment->confirmed_at ?? $payment->created_at)->timezone('Asia/Jakarta')->format('d M Y H:i') }}</td>
                            <td class="py-2">{{ $payment->typeLabel() }}</td>
                            <td class="py-2">{{ $payment->methodLabel() }}</td>
                            <td class="py-2 text-right">{{ $money($payment->amount) }}</td>
                            <td class="py-2 text-right">{{ $payment->statusLabel() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <p class="mt-8 border-t border-[#e4e5dc] pt-4 text-xs text-[#5A6475]">Dokumen ini dihasilkan otomatis oleh sistem Javatekno dan sah tanpa tanda tangan.</p>
    </article>
</section>
@endsection
