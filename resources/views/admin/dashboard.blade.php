@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-sm text-[#5A6475]">{{ now()->timezone('Asia/Jakarta')->translatedFormat('l, d F Y') }}</p>
        <h1 class="page-heading mt-2">Ringkasan <span class="text-[#1257E3]">operasional</span></h1>
    </div>
    <a href="{{ route('admin.reports.index') }}" class="secondary-button">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M4 20h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Ekspor laporan
    </a>
</div>

<div class="metric-strip mt-7 rounded-xl">
    <article class="metric-item">
        <p class="metric-label">Seluruh booking</p>
        <strong class="metric-value">{{ number_format($bookingCount) }}</strong>
    </article>
    <article class="metric-item">
        <p class="metric-label">Aktif</p>
        <strong class="metric-value">{{ number_format($activeBookings) }}</strong>
    </article>
    <article class="metric-item">
        <p class="metric-label">Unit kendaraan</p>
        <strong class="metric-value">{{ number_format($vehicleCount) }}</strong>
    </article>
    <article class="metric-item">
        <p class="metric-label">Pembayaran lunas</p>
        <strong class="metric-value text-[1.55rem]">Rp{{ number_format($paymentTotal, 0, ',', '.') }}</strong>
    </article>
</div>

<div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_340px]">
    <section class="surface rounded-xl">
        <header class="surface-header">
            <div>
                <p class="text-xs font-medium text-[#5A6475]">Operasi hari ini</p>
                <h2 class="mt-1 text-lg font-medium">Status perjalanan</h2>
            </div>
            <a href="{{ route('admin.trips.index') }}" class="text-sm font-medium text-[#1257E3]">Kelola</a>
        </header>
        <div class="divide-y divide-[#e8e8e1]">
            <div class="data-row">
                <div class="flex items-center gap-3">
                    <span class="status-dot"></span>
                    <div><p class="font-medium">Keberangkatan dijadwalkan</p><p class="mt-0.5 text-sm text-[#5A6475]">Belum berangkat atau sedang boarding</p></div>
                </div>
                <strong class="text-xl">{{ number_format($departureCount) }}</strong>
            </div>
            <div class="data-row">
                <div class="flex items-center gap-3">
                    <span class="h-2 w-2 rounded-full bg-[#87958f] shadow-[0_0_0_4px_#e7eae7]"></span>
                    <div><p class="font-medium">Booking dibatalkan</p><p class="mt-0.5 text-sm text-[#5A6475]">Pembatalan pelanggan atau jadwal</p></div>
                </div>
                <strong class="text-xl">{{ number_format($cancelledBookings) }}</strong>
            </div>
            <div class="data-row">
                <div class="flex items-center gap-3">
                    <span class="h-2 w-2 rounded-full bg-[#b54b35] shadow-[0_0_0_4px_#f5ddd5]"></span>
                    <div><p class="font-medium">Notifikasi gagal</p><p class="mt-0.5 text-sm text-[#5A6475]">Perlu pemeriksaan dan retry</p></div>
                </div>
                <strong class="text-xl">{{ number_format($failedNotifications) }}</strong>
            </div>
        </div>
    </section>

    <aside class="surface rounded-xl">
        <header class="surface-header">
            <h2 class="text-lg font-medium">Aktivitas terbaru</h2>
        </header>
        <div>
            @forelse ($auditLogs as $log)
                <div class="data-row items-start">
                    <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-[#1257E3]"></span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold">{{ $log->action }}</p>
                        <p class="mt-1 text-xs text-[#5A6475]">{{ $log->entity }} #{{ $log->entity_id }} · {{ $log->created_at->timezone('Asia/Jakarta')->format('H:i') }}</p>
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-[#5A6475]">Belum ada aktivitas tercatat.</div>
            @endforelse
        </div>
    </aside>
</div>
<a href="{{ route('admin.rentals.index') }}" class="surface mt-5 flex flex-wrap justify-between gap-4 rounded-xl p-5">
    <span class="font-bold">Rental mobil</span>
    <span>{{ $rentalCount }} pesanan · {{ $rentalActive }} aktif · pendapatan Rp{{ number_format($rentalRevenue, 0, ',', '.') }}</span>
</a>
@endsection
