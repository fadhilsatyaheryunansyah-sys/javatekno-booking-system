@extends('layouts.admin')
@section('title', 'Pemesanan')
@section('content')
<a href="{{ route('admin.rentals.index') }}" class="primary-button mb-4 inline-flex">Rental mobil</a>
<a href="{{ route('admin.customers.index') }}" class="secondary-button mb-4 inline-flex">Data pelanggan</a>
<a href="{{ route('admin.templates.index') }}" class="secondary-button mb-4 inline-flex">Template WhatsApp</a>
<div class="mb-7">
    <p class="text-sm font-bold text-[#66736f]">Data pemesanan pelanggan</p>
    <h1 class="page-heading mt-2">Pemesanan</h1>
</div>
<form method="get" class="mb-5 flex flex-wrap gap-3">
    <input name="q" value="{{ $search }}" placeholder="Cari kode, nama, atau WhatsApp" class="admin-field max-w-xs">
    <select name="status" class="admin-field max-w-[200px]">
        <option value="">Semua status</option>
        @foreach (['pending_payment' => 'Menunggu pembayaran', 'confirmed' => 'Terkonfirmasi', 'cancelled' => 'Dibatalkan', 'expired' => 'Kedaluwarsa', 'completed' => 'Selesai'] as $value => $label)
            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="primary-button">Cari</button>
</form>
<div class="surface overflow-hidden rounded-xl">
@foreach ($bookings as $booking)
    <a href="{{ route('admin.bookings.show', $booking) }}" class="data-row">
        <div>
            <strong class="font-mono text-sm">{{ $booking->booking_code }}</strong>
            <p class="mt-1 text-sm text-[#66736f]">{{ $booking->customer->name }} · {{ $booking->customer->whatsapp_number }}</p>
            <p class="mt-1 text-xs text-[#66736f]">{{ $booking->schedule->route->name }} · {{ $booking->schedule->departure_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>
        </div>
        <div class="text-right">
            <strong>Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</strong>
            <p class="mt-1 text-xs font-black uppercase text-[#66736f]">{{ $booking->statusLabel() }}</p>
        </div>
    </a>
@endforeach
@if ($bookings->isEmpty())
    <div class="px-5 py-12 text-center text-sm text-[#66736f]">Tidak ada pemesanan yang cocok.</div>
@endif
</div>
<div class="mt-5">{{ $bookings->links() }}</div>
@endsection
