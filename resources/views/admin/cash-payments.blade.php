@extends('layouts.admin')
@section('title', 'Pembayaran tunai')
@section('content')
<div class="mb-7">
    <p class="text-sm font-bold text-[#66736f]">Konfirmasi di loket</p>
    <h1 class="page-heading mt-2">Pembayaran tunai</h1>
</div>
@php
    $labels = ['full' => 'Pembayaran penuh', 'dp' => 'DP', 'settlement' => 'Pelunasan'];
@endphp
<div class="surface overflow-hidden rounded-xl">
@foreach ($payments as $payment)
    @php
        $booking = $payment->booking;
        $deadline = $payment->payment_type === 'settlement' ? $booking->dp_due_at : $booking->payment_expires_at;
        $open = in_array($booking->status, ['pending_payment', 'confirmed'], true) && (! $deadline || $deadline->isFuture());
    @endphp
    <article class="data-row">
        <div>
            <strong class="font-mono text-sm">{{ $booking->booking_code }}</strong>
            <span class="ml-2 rounded-full bg-[#eef1ec] px-2 py-0.5 text-xs font-bold">{{ $labels[$payment->payment_type] ?? $payment->payment_type }}</span>
            <p class="mt-1 text-sm text-[#66736f]">{{ $booking->customer->name }} · {{ $booking->customer->whatsapp_number }}</p>
            <p class="mt-1 text-xs text-[#66736f]">{{ $booking->schedule->route->name }} · {{ $booking->schedule->departure_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>
            @if ($deadline)
                <p class="mt-1 text-xs {{ $open ? 'text-[#66736f]' : 'font-bold text-[#C5221F]' }}">Batas: {{ $deadline->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB{{ $open ? '' : ' (lewat)' }}</p>
            @endif
        </div>
        <div class="text-right">
            <strong>Rp{{ number_format($payment->amount, 0, ',', '.') }}</strong>
            @if ($open)
                <form method="post" action="{{ route('booking.confirm-cash', $booking) }}" class="mt-2"
                      onsubmit="return confirm('Konfirmasi uang tunai Rp{{ number_format($payment->amount, 0, ',', '.') }} sudah diterima?')">
                    @csrf
                    <input type="hidden" name="amount" value="{{ $payment->amount }}">
                    <button type="submit" class="primary-button">Terima tunai</button>
                </form>
            @else
                <p class="mt-2 text-xs font-bold uppercase text-[#C5221F]">Tidak dapat dikonfirmasi</p>
            @endif
        </div>
    </article>
@endforeach
@if ($payments->isEmpty())
    <div class="px-5 py-12 text-center text-sm text-[#66736f]">Tidak ada pembayaran tunai yang menunggu konfirmasi.</div>
@endif
</div>
@endsection
