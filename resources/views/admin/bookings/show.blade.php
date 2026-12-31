@extends('layouts.admin')
@section('title', 'Pemesanan '.$booking->booking_code)
@section('content')
@php($money = fn ($n) => 'Rp'.number_format($n, 0, ',', '.'))
<div class="mb-7">
    <a href="{{ route('admin.bookings.index') }}" class="text-sm font-bold text-[#66736f]">← Semua pemesanan</a>
    <h1 class="page-heading mt-2 font-mono">{{ $booking->booking_code }}</h1>
    <p class="mt-1 text-sm font-bold uppercase text-[#66736f]">{{ $booking->statusLabel() }}</p>
</div>
<div class="surface mb-5 rounded-xl p-5">
    <p class="font-bold">Keputusan admin: {{ ['accepted' => 'Diterima', 'rejected' => 'Ditolak - '.$booking->admin_note][$booking->admin_decision] ?? 'Belum diputuskan' }}</p>
    @error('review')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
    @if (! $booking->admin_decision && in_array($booking->status, \App\Services\Booking\CancellationService::CANCELLABLE, true))
        <div class="mt-3 flex flex-wrap items-center gap-3">
            @if ($booking->status === 'confirmed')
                <form method="post" action="{{ route('admin.bookings.accept', $booking) }}">@csrf<button class="primary-button">Terima pesanan</button></form>
            @endif
            <form method="post" action="{{ route('admin.bookings.reject', $booking) }}" class="flex flex-wrap gap-2">@csrf
                <input name="reason" required maxlength="200" placeholder="Alasan penolakan" class="admin-field"><button class="secondary-button">Tolak pesanan</button>
            </form>
        </div>
    @endif
</div>
<div class="grid gap-5 lg:grid-cols-2">
    <section class="surface rounded-xl p-5">
        <h2 class="text-lg font-bold">Data penumpang</h2>
        <dl class="mt-3 space-y-2 text-sm">
            <div class="flex justify-between gap-4"><dt class="text-[#66736f]">Nama</dt><dd class="font-semibold">{{ $booking->customer->name }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-[#66736f]">Nomor KTP</dt><dd class="font-mono font-semibold">{{ $booking->id_number ?? '-' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-[#66736f]">WhatsApp</dt><dd class="font-semibold">{{ $booking->customer->whatsapp_number }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-[#66736f]">Email</dt><dd class="font-semibold">{{ $booking->contact_email ?? '-' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-[#66736f]">Catatan</dt><dd class="text-right font-semibold">{{ $booking->notes ?? '-' }}</dd></div>
        </dl>
    </section>
    <section class="surface rounded-xl p-5">
        <h2 class="text-lg font-bold">Perjalanan</h2>
        <dl class="mt-3 space-y-2 text-sm">
            <div class="flex justify-between gap-4"><dt class="text-[#66736f]">Rute</dt><dd class="font-semibold">{{ $booking->schedule->route->name }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-[#66736f]">Berangkat</dt><dd class="font-semibold">{{ $booking->schedule->departure_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-[#66736f]">Kendaraan</dt><dd class="font-semibold">{{ $booking->vehicle->name }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-[#66736f]">Kursi</dt><dd class="font-semibold">{{ $booking->seats->pluck('seat.seat_code')->filter()->join(', ') ?: '-' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-[#66736f]">Titik jemput</dt><dd class="text-right font-semibold">{{ $booking->pickupPoint?->name ?? '-' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-[#66736f]">Alamat jemput</dt><dd class="text-right font-semibold">{{ $booking->pickup_address ?? '-' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-[#66736f]">Alamat tujuan</dt><dd class="text-right font-semibold">{{ $booking->dropoff_address ?? '-' }}</dd></div>
        </dl>
    </section>
</div>
<section class="surface mt-5 overflow-hidden rounded-xl">
    <h2 class="px-5 pt-5 text-lg font-bold">Pembayaran · total {{ $money($booking->total_amount) }}</h2>
    @foreach ($booking->payments->sortByDesc('id') as $payment)
        <article class="data-row">
            <div>
                <strong class="text-sm">{{ $payment->typeLabel() }} · {{ $payment->methodLabel() }}</strong>
                <p class="mt-1 text-xs text-[#66736f]">{{ $payment->statusLabel() }}@if ($payment->rejection_reason) · {{ $payment->rejection_reason }}@endif</p>
            </div>
            <div class="text-right">
                <strong>{{ $money($payment->amount) }}</strong>
                @if ($payment->proof_path)<a href="{{ route('admin.payments.proof', $payment) }}" target="_blank" rel="noopener" class="mt-1 block text-xs font-bold underline">Lihat bukti</a>@endif
            </div>
        </article>
    @endforeach
    @if ($booking->payments->isEmpty())<p class="px-5 py-6 text-sm text-[#66736f]">Belum ada pembayaran.</p>@endif
</section>
@if ($refunds->isNotEmpty())
<section class="surface mt-5 overflow-hidden rounded-xl">
    <h2 class="px-5 pt-5 text-lg font-bold">Refund</h2>
    @foreach ($refunds as $refund)
        <article class="data-row"><div><p class="text-sm">{{ $refund->reason }}</p></div><div class="text-right"><strong>{{ $money($refund->amount) }}</strong><p class="text-xs font-black uppercase text-[#66736f]">{{ $refund->status }}</p></div></article>
    @endforeach
</section>
@endif
@endsection
