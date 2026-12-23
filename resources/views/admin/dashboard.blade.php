@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <article class="rounded-xl bg-white p-5 shadow"><p class="text-sm text-slate-500">Booking</p><strong class="text-3xl">{{ $bookingCount }}</strong></article>
    <article class="rounded-xl bg-white p-5 shadow"><p class="text-sm text-slate-500">Booking aktif</p><strong class="text-3xl">{{ $activeBookings }}</strong></article>
    <article class="rounded-xl bg-white p-5 shadow"><p class="text-sm text-slate-500">Kendaraan</p><strong class="text-3xl">{{ $vehicleCount }}</strong></article>
    <article class="rounded-xl bg-white p-5 shadow"><p class="text-sm text-slate-500">Pembayaran lunas</p><strong class="text-2xl">Rp{{ number_format($paymentTotal, 0, ',', '.') }}</strong></article>
</div>
<section class="mt-6 rounded-xl bg-white p-5 shadow">
    <h2 class="text-lg font-semibold">Ringkasan operasional</h2>
    <p class="mt-3">Keberangkatan: {{ $departureCount }} · Dibatalkan: {{ $cancelledBookings }} · Notifikasi gagal: {{ $failedNotifications }}</p>
</section>
<section class="mt-6 rounded-xl bg-white p-5 shadow">
    <h2 class="text-lg font-semibold">Audit terbaru</h2>
    @foreach ($auditLogs as $log)
        <p class="mt-2 text-sm">{{ $log->created_at }} · {{ $log->action }} · {{ $log->entity }} #{{ $log->entity_id }}</p>
    @endforeach
</section>
@endsection
