@extends('layouts.customer')
@section('title', $vehicle->name.' - Javatekno')
@section('content')
<section class="mx-auto max-w-7xl px-4 py-8 lg:px-8 lg:py-12">
    <a href="{{ route('catalog') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#5A6475]">← Kembali ke armada</a>

    <div class="mt-5 grid gap-6 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)]">
        <div class="min-w-0">@include('customer.partials.vehicle-gallery')</div>
        <div>
            <p class="text-sm font-medium text-[#1257E3]">{{ $vehicle->vehicleType->service_type === 'bus' ? 'Bus' : 'Travel' }} · {{ $vehicle->vehicleType->name }}</p>
            <h1 class="mt-2 text-3xl font-medium tracking-tight">{{ $vehicle->name }}</h1>
            @if ($vehicle->description)<p class="mt-3 text-[#5A6475]">{{ $vehicle->description }}</p>@endif
            <dl class="mt-5 grid grid-cols-2 gap-4 text-sm">
                <div class="rounded-xl bg-[#EEF2F8] p-4"><dt class="text-[#5A6475]">Kapasitas</dt><dd class="mt-1 text-lg font-semibold">{{ $vehicle->seatLayoutTemplate?->capacity ?? $vehicle->capacity }} kursi</dd></div>
                <div class="rounded-xl bg-[#EEF2F8] p-4"><dt class="text-[#5A6475]">Harga mulai dari</dt><dd class="mt-1 text-lg font-semibold text-[#1257E3]">{{ $lowest ? 'Rp'.number_format($lowest, 0, ',', '.') : 'Belum tersedia' }}</dd></div>
                <div class="rounded-xl bg-[#EEF2F8] p-4"><dt class="text-[#5A6475]">Jenis layanan</dt><dd class="mt-1 font-semibold">{{ $vehicle->vehicleType->service_type === 'bus' ? 'Bus' : 'Travel / mobil' }}</dd></div>
                <div class="rounded-xl bg-[#EEF2F8] p-4"><dt class="text-[#5A6475]">Layout kursi</dt><dd class="mt-1 font-semibold">{{ $vehicle->seatLayoutTemplate?->name ?? 'Standar' }}</dd></div>
            </dl>
            <h2 class="mt-6 text-lg font-medium">Fasilitas</h2>
            <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                @forelse ($vehicle->facilities as $facility)
                    <li class="flex items-center gap-2 text-sm"><span class="grid h-5 w-5 place-items-center rounded-full bg-[#DFF5E4] text-xs text-[#176B39]">✓</span>{{ $facility->name }}</li>
                @empty
                    <li class="text-sm text-[#5A6475]">Belum ada data fasilitas.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <h2 class="mt-10 text-2xl font-medium tracking-tight">Jadwal keberangkatan terdekat</h2>
    <div class="mt-4 space-y-3">
        @forelse ($rows as $row)
            @php($schedule = $row['schedule'])
            <article class="surface flex flex-wrap items-center justify-between gap-4 rounded-xl px-5 py-4">
                <div>
                    <p class="font-medium">{{ $schedule->route->name }}</p>
                    <p class="mt-1 text-sm text-[#5A6475]">{{ $schedule->departure_at->timezone('Asia/Jakarta')->translatedFormat('l, d M Y') }} · {{ $schedule->departure_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</p>
                </div>
                <div class="text-sm"><span class="font-semibold">{{ $row['available'] }}</span> kursi tersedia</div>
                <div class="font-semibold text-[#1257E3]">{{ $row['price'] ? 'Rp'.number_format($row['price'], 0, ',', '.') : 'Belum tersedia' }}</div>
                @if ($row['available'] > 0 && $row['price'])
                    <a href="{{ route('booking.create', [$schedule, $vehicle]) }}" class="customer-primary px-5">Pilih</a>
                @else
                    <span class="rounded-lg bg-[#EEF2F8] px-5 py-2.5 text-sm text-[#5A6475]">{{ $row['available'] > 0 ? 'Belum tersedia' : 'Penuh' }}</span>
                @endif
            </article>
        @empty
            <p class="rounded-xl border border-[#dedfd7] bg-white px-6 py-10 text-center text-[#5A6475]">Belum ada jadwal untuk kendaraan ini.</p>
        @endforelse
    </div>
</section>
@endsection
