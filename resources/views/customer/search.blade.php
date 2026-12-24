@extends('layouts.customer')
@section('title', 'Cari Jadwal - Javatekno')
@section('progress')
    <span class="journey-step active"><span class="journey-index">1</span>Cari jadwal</span>
    <span class="h-px w-8 bg-[#ccd1cb]"></span>
    <span class="journey-step"><span class="journey-index">2</span>Pilih kursi</span>
    <span class="h-px w-8 bg-[#ccd1cb]"></span>
    <span class="journey-step"><span class="journey-index">3</span>Pembayaran</span>
@endsection
@section('content')
<section class="customer-hero px-4 pb-24 pt-14 lg:px-8 lg:pb-28 lg:pt-20">
    <div class="mx-auto max-w-7xl">
        <p class="text-sm font-black uppercase tracking-[0.18em] text-[#f3a982]">Jadwal hari ini</p>
        <h1 class="mt-3 max-w-3xl text-4xl font-black leading-[1.04] tracking-tight text-white lg:text-6xl">
            Temukan perjalanan.<br>Pilih kursimu sendiri.
        </h1>
        <p class="mt-5 max-w-xl text-base leading-7 text-[#d7e0dc] lg:text-lg">
            Cari rute, bandingkan kendaraan yang tersedia, dan lanjutkan pemesanan dalam satu alur.
        </p>
    </div>
</section>

<section class="relative z-10 mx-auto -mt-16 max-w-7xl px-4 lg:-mt-20 lg:px-8">
    <form method="get" class="customer-search-panel rounded-2xl p-5 lg:p-7">
        <div class="grid gap-4 lg:grid-cols-[240px_minmax(0,1fr)_180px] lg:items-end">
            <label class="text-sm font-black text-[#173f35]">Tanggal berangkat
                <input type="date" name="date" value="{{ request('date', now()->toDateString()) }}" required class="customer-field mt-2">
            </label>
            <label class="text-sm font-black text-[#173f35]">Rute perjalanan
                <select name="route_id" required class="customer-field mt-2">
                    <option value="">Pilih rute</option>
                    @foreach ($routes as $route)
                        <option value="{{ $route->id }}" @selected((string) request('route_id') === (string) $route->id)>{{ $route->name }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="customer-primary h-[46px]">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="6" stroke="currentColor" stroke-width="1.8"/><path d="M16 16l4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                Cari jadwal
            </button>
        </div>
    </form>
</section>

<section class="mx-auto max-w-7xl px-4 pb-16 pt-9 lg:px-8 lg:pt-12">
    @if (request()->filled(['date', 'route_id']))
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-sm font-bold text-[#66736f]">{{ \Carbon\Carbon::parse(request('date'))->translatedFormat('l, d F Y') }}</p>
                <h2 class="mt-1 text-2xl font-black tracking-tight text-[#19211f]">Jadwal tersedia</h2>
            </div>
            @if ($schedules->isNotEmpty())
                <p class="text-sm font-bold text-[#66736f]">{{ $schedules->count() }} keberangkatan</p>
            @endif
        </div>

        @forelse ($schedules as $schedule)
            @foreach ($schedule->vehicles as $vehicle)
                @php
                    $tariff = $schedule->route->tariffs()
                        ->where('vehicle_type_id', $vehicle->vehicle_type_id)
                        ->where('valid_from', '<=', now()->toDateString())
                        ->where(fn ($query) => $query->whereNull('valid_until')->orWhere('valid_until', '>=', now()->toDateString()))
                        ->latest('valid_from')->first();
                @endphp
                <article class="schedule-row surface mb-3 rounded-xl overflow-hidden">
                    <div class="px-5 py-5">
                        <p class="text-xs font-black uppercase tracking-wider text-[#66736f]">Berangkat</p>
                        <p class="mt-2 text-2xl font-black tabular-nums">{{ $schedule->departure_at->timezone('Asia/Jakarta')->format('H:i') }}</p>
                        <p class="mt-1 text-xs font-bold text-[#66736f]">WIB</p>
                    </div>
                    <div class="border-x border-[#e4e5dc] px-5 py-5">
                        <p class="text-lg font-black">{{ $schedule->route->name }}</p>
                        <p class="mt-2 text-sm text-[#66736f]">{{ $schedule->route->origin }} → {{ $schedule->route->destination }}</p>
                        <p class="mt-1 text-sm font-bold text-[#173f35]">{{ $vehicle->name }}</p>
                    </div>
                    <div class="px-5 py-5">
                        <p class="text-xs font-black uppercase tracking-wider text-[#66736f]">Kursi tersedia</p>
                        <p class="mt-2 text-lg font-black">{{ $vehicle->seatLayoutTemplate?->capacity ?? $vehicle->capacity }} kursi</p>
                        <p class="mt-1 text-xs text-[#66736f]">{{ $vehicle->seatLayoutTemplate?->name ?? 'Layout standar' }}</p>
                    </div>
                    <div class="flex flex-col justify-center border-l border-[#e4e5dc] px-5 py-5">
                        <p class="text-xs font-black uppercase tracking-wider text-[#66736f]">Mulai dari</p>
                        <p class="mt-1 text-lg font-black text-[#c9532d]">{{ $tariff ? 'Rp'.number_format($tariff->price_per_seat, 0, ',', '.') : 'Belum tersedia' }}</p>
                        <a href="{{ route('booking.create', [$schedule, $vehicle]) }}" class="customer-primary mt-3 w-full px-3">Pilih</a>
                    </div>
                </article>
            @endforeach
        @empty
            <article class="surface rounded-xl px-6 py-14 text-center">
                <svg class="mx-auto text-[#173f35]" width="44" height="44" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 17h14M7 17l-1 3m11-3 1 3M6 14V8a6 6 0 0 1 12 0v6H6Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <h3 class="mt-4 text-xl font-black">Belum ada jadwal pada pencarian ini</h3>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-[#66736f]">Coba pilih tanggal lain atau rute yang berbeda untuk melihat keberangkatan yang tersedia.</p>
            </article>
        @endforelse
    @else
        <div class="grid gap-5 md:grid-cols-3">
            <article class="border-t-2 border-[#173f35] py-5">
                <p class="text-sm font-black text-[#173f35]">01 · Pilih rute</p>
                <p class="mt-2 text-sm leading-6 text-[#66736f]">Tentukan tanggal dan tujuan perjalanan.</p>
            </article>
            <article class="border-t-2 border-[#e66a3c] py-5">
                <p class="text-sm font-black text-[#173f35]">02 · Tentukan kursi</p>
                <p class="mt-2 text-sm leading-6 text-[#66736f]">Lihat kendaraan dan layout kursi yang tersedia.</p>
            </article>
            <article class="border-t-2 border-[#b7a98a] py-5">
                <p class="text-sm font-black text-[#173f35]">03 · Selesaikan booking</p>
                <p class="mt-2 text-sm leading-6 text-[#66736f]">Verifikasi WhatsApp, bayar, lalu terima tiket QR.</p>
            </article>
        </div>
    @endif
</section>
@endsection
