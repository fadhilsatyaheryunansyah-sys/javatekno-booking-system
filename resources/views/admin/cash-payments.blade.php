@extends('layouts.admin')
@section('title', 'Pembayaran manual')
@section('content')
<div class="mb-7">
    <p class="text-sm font-bold text-[#66736f]">Konfirmasi di loket dan verifikasi transfer</p>
    <h1 class="page-heading mt-2">Pembayaran tunai &amp; transfer</h1>
</div>
<div class="surface overflow-hidden rounded-xl">
@foreach ($payments as $payment)
    @php
        $booking = $payment->booking;
        $deadline = $payment->payment_type === 'settlement' ? $booking->dp_due_at : $booking->payment_expires_at;
        $open = in_array($booking->status, ['pending_payment', 'confirmed'], true) && (! $deadline || $deadline->isFuture());
        $transfer = $payment->method === 'transfer';
    @endphp
    <article class="data-row">
        <div>
            <strong class="font-mono text-sm">{{ $booking->booking_code }}</strong>
            <span class="ml-2 rounded-full bg-[#eef1ec] px-2 py-0.5 text-xs font-bold">{{ $payment->typeLabel() }}</span>
            <span class="ml-1 rounded-full bg-[#e8eefc] px-2 py-0.5 text-xs font-bold">{{ $payment->methodLabel() }}</span>
            <p class="mt-1 text-sm text-[#66736f]">{{ $booking->customer->name }} · {{ $booking->customer->whatsapp_number }}</p>
            <p class="mt-1 text-xs text-[#66736f]">{{ $booking->schedule->route->name }} · {{ $booking->schedule->departure_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>
            @if ($deadline)
                <p class="mt-1 text-xs {{ $open ? 'text-[#66736f]' : 'font-bold text-[#C5221F]' }}">Batas: {{ $deadline->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB{{ $open ? '' : ' (lewat)' }}</p>
            @endif
            @if ($transfer)
                <p class="mt-1 text-xs font-bold {{ $payment->status === 'awaiting_verification' ? 'text-[#176B39]' : 'text-[#8A5A00]' }}">{{ $payment->statusLabel() }}@if ($payment->proof_uploaded_at) · diunggah {{ $payment->proof_uploaded_at->timezone('Asia/Jakarta')->format('d M H:i') }}@endif</p>
            @endif
        </div>
        <div class="text-right">
            <strong>Rp{{ number_format($payment->amount, 0, ',', '.') }}</strong>
            @if (! $open)
                <p class="mt-2 text-xs font-bold uppercase text-[#C5221F]">Tidak dapat dikonfirmasi</p>
            @elseif ($transfer)
                @if ($payment->status === 'awaiting_verification')
                    <a href="{{ route('admin.payments.proof', $payment) }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-bold underline">Lihat bukti</a>
                    <form method="post" action="{{ route('admin.payments.verify', $payment) }}" class="mt-2"
                          onsubmit="return confirm('Nominal dan rekening sudah sesuai? Booking akan dikonfirmasi.')">
                        @csrf
                        <button type="submit" class="primary-button">Verifikasi</button>
                    </form>
                    <form method="post" action="{{ route('admin.payments.reject', $payment) }}" class="mt-2 flex gap-2">
                        @csrf
                        <input name="reason" required maxlength="200" placeholder="Alasan penolakan" class="admin-field !py-1.5 text-sm">
                        <button type="submit" class="secondary-button">Tolak</button>
                    </form>
                @else
                    <p class="mt-2 text-xs text-[#66736f]">Menunggu pelanggan mengunggah bukti.</p>
                @endif
            @else
                <form method="post" action="{{ route('booking.confirm-cash', $booking) }}" class="mt-2"
                      onsubmit="return confirm('Konfirmasi uang tunai Rp{{ number_format($payment->amount, 0, ',', '.') }} sudah diterima?')">
                    @csrf
                    <input type="hidden" name="amount" value="{{ $payment->amount }}">
                    <button type="submit" class="primary-button">Terima tunai</button>
                </form>
            @endif
        </div>
    </article>
@endforeach
@if ($payments->isEmpty())
    <div class="px-5 py-12 text-center text-sm text-[#66736f]">Tidak ada pembayaran tunai atau transfer yang menunggu.</div>
@endif
</div>
@endsection
