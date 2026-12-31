@extends('layouts.customer')
@section('title', 'Cari Jadwal - Javatekno')
@section('progress')
    <span class="journey-step active"><span class="journey-index">1</span>Cari jadwal</span>
    <span class="h-px w-8 bg-[rgba(11,18,32,0.16)]"></span>
    <span class="journey-step"><span class="journey-index">2</span>Pilih kursi</span>
    <span class="h-px w-8 bg-[rgba(11,18,32,0.16)]"></span>
    <span class="journey-step"><span class="journey-index">3</span>Pembayaran</span>
<script>
    (function () {
        var filter = document.getElementById('service-filter');
        var select = document.getElementById('route-select');
        if (!filter || !select) return;
        function apply() {
            var service = filter.value;
            Array.prototype.forEach.call(select.options, function (option) {
                if (!option.value) return;
                var hide = service !== '' && option.dataset.service !== service;
                option.hidden = hide;
                option.disabled = hide;
            });
            var current = select.options[select.selectedIndex];
            if (current && current.disabled) select.value = '';
        }
        filter.addEventListener('change', apply);
        var chosen = select.options[select.selectedIndex];
        if (chosen && chosen.dataset.service) filter.value = chosen.dataset.service;
        apply();
    })();
</script>
@endsection
@section('content')
<section class="customer-hero px-4 pb-24 pt-14 lg:px-8 lg:pb-28 lg:pt-20">
    <div class="mx-auto max-w-7xl">
        <p class="text-sm font-medium text-[#EDF4FF]">Jadwal hari ini</p>
        <h1 class="mt-3 max-w-3xl text-4xl font-medium leading-[1.08] tracking-tight text-white lg:text-6xl">
            Temukan perjalanan.<br>Pilih kursimu sendiri.
        </h1>
        <p class="mt-5 max-w-xl text-base leading-7 text-[#EDF4FF] lg:text-lg">
            Cari rute, bandingkan kendaraan yang tersedia, dan lanjutkan pemesanan dalam satu alur.
        </p>
    </div>
</section>

<section class="relative z-10 mx-auto -mt-16 max-w-7xl px-4 lg:-mt-20 lg:px-8">
    <form method="get" class="customer-search-panel rounded-2xl p-5 lg:p-7">
        <div class="grid gap-4 lg:grid-cols-[220px_190px_minmax(0,1fr)_180px] lg:items-end">
            <label class="text-sm font-medium text-[#0B1220]">Tanggal berangkat
                <input type="date" name="date" value="{{ request('date', now()->toDateString()) }}" required class="customer-field mt-2">
            </label>
            <label class="text-sm font-medium text-[#0B1220]">Jenis layanan
                <select id="service-filter" class="customer-field mt-2">
                    <option value="">Semua layanan</option>
                    <option value="travel">Travel / mobil</option>
                    <option value="bus">Bus</option>
                </select>
            </label>
            <label class="text-sm font-medium text-[#0B1220]">Rute perjalanan
                <select name="route_id" id="route-select" required class="customer-field mt-2">
                    <option value="">Pilih rute</option>
                    @foreach ($routes as $route)
                        <option value="{{ $route->id }}" data-service="{{ $route->service_type }}" @selected((string) request('route_id') === (string) $route->id)>{{ $route->name }} ({{ $route->service_type === 'bus' ? 'Bus' : 'Travel' }})</option>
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
                <p class="text-sm text-[#5A6475]">{{ \Carbon\Carbon::parse(request('date'))->translatedFormat('l, d F Y') }}</p>
                <h2 class="mt-1 text-2xl font-medium tracking-tight text-[#0B1220]">Jadwal tersedia</h2>
            </div>
            @if ($schedules->isNotEmpty())
                <p class="text-sm text-[#5A6475]">{{ $schedules->count() }} keberangkatan</p>
            @endif
        </div>

        @forelse ($schedules as $schedule)
            @foreach ($schedule->vehicles as $vehicle)
                @php
                    $tariff = $pricing->tariff($schedule->route, $vehicle->vehicle_type_id);
                @endphp
                <article class="schedule-row surface mb-3 rounded-xl overflow-hidden">
                    <div class="px-5 py-5">
                        <p class="text-xs font-medium text-[#5A6475]">Berangkat</p>
                        <p class="mt-2 figure">{{ $schedule->departure_at->timezone('Asia/Jakarta')->format('H:i') }}</p>
                        <p class="mt-1 text-xs text-[#5A6475]">WIB</p>
                    </div>
                    <div class="border-x border-[#e4e5dc] px-5 py-5">
                        <p class="text-lg font-medium">{{ $schedule->route->name }}</p>
                        <p class="mt-2 text-sm text-[#5A6475]">{{ $schedule->route->origin }} → {{ $schedule->route->destination }}</p>
                        <a href="{{ route('vehicle.show', $vehicle) }}" class="mt-1 inline-block text-sm font-medium text-[#1257E3] underline-offset-2 hover:underline">{{ $vehicle->name }} · lihat detail</a>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($vehicle->facilities->take(3) as $facility)
                                <span class="rounded-full bg-[#EEF2F8] px-2 py-0.5 text-xs">{{ $facility->name }}</span>
                            @endforeach
                        </div>
                    </div>
                    <div class="px-5 py-5">
                        <p class="text-xs font-medium text-[#5A6475]">Kursi tersedia</p>
                        @php($left = $seats->availableCount($schedule, $vehicle))
                        <p class="mt-2 text-lg font-semibold {{ $left === 0 ? 'text-[#C5221F]' : '' }}">{{ $left === 0 ? 'Penuh' : $left.' kursi' }}</p>
                        <p class="mt-1 text-xs text-[#5A6475]">dari {{ $seats->totalSeats($vehicle) }} kursi</p>
                    </div>
                    <div class="flex flex-col justify-center border-l border-[#e4e5dc] px-5 py-5">
                        <p class="text-xs font-medium text-[#5A6475]">Mulai dari</p>
                        <p class="mt-1 text-lg font-semibold text-[#1257E3]">{{ $tariff ? 'Rp'.number_format($tariff->price_per_seat, 0, ',', '.') : 'Belum tersedia' }}</p>
                        @if ($left > 0)
                            <a href="{{ route('booking.create', [$schedule, $vehicle]) }}" class="customer-primary mt-3 w-full px-3">Pilih</a>
                        @else
                            <span class="mt-3 block rounded-lg bg-[#EEF2F8] px-3 py-2.5 text-center text-sm text-[#5A6475]">Kursi penuh</span>
                        @endif
                    </div>
                </article>
            @endforeach
        @empty
            <article class="surface rounded-xl px-6 py-14 text-center">
                <svg class="mx-auto text-[#1257E3]" width="44" height="44" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 17h14M7 17l-1 3m11-3 1 3M6 14V8a6 6 0 0 1 12 0v6H6Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <h3 class="mt-4 text-xl font-medium">Belum ada jadwal pada pencarian ini</h3>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-[#5A6475]">Coba pilih tanggal lain atau rute yang berbeda untuk melihat keberangkatan yang tersedia.</p>
            </article>
        @endforelse
    @else
        <div class="grid gap-5 rounded-[20px] border border-[rgba(11,18,32,0.08)] bg-[#EEF2F8] p-6 md:grid-cols-2">
            <article>
                <p class="text-sm font-medium text-[#1257E3]">Jadwal dan kendaraan</p>
                <p class="mt-2 max-w-md text-sm leading-6 text-[#5A6475]">Tentukan tanggal dan rute, lalu bandingkan waktu dan kursi yang tersedia.</p>
            </article>
            <article>
                <p class="text-sm font-medium text-[#1257E3]">Kursi dan pembayaran</p>
                <p class="mt-2 max-w-md text-sm leading-6 text-[#5A6475]">Pilih kursi, verifikasi WhatsApp, lalu selesaikan pembayaran.</p>
            </article>
        </div>
    @endif
</section>
@endsection
