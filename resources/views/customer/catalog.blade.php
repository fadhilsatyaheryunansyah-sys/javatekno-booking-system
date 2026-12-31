@extends('layouts.customer')
@section('title', 'Armada & Layanan - Javatekno')
@section('content')
<section class="mx-auto max-w-7xl px-4 py-10 lg:px-8 lg:py-14">
    <p class="text-sm font-medium text-[#1257E3]">Armada & layanan</p>
    <h1 class="mt-2 text-3xl font-medium tracking-tight lg:text-5xl">Pilih kendaraan perjalananmu</h1>
    <p class="mt-3 max-w-2xl text-[#5A6475]">Lihat kapasitas, fasilitas, dan harga mulai dari setiap kendaraan, lalu cari jadwal keberangkatannya.</p>

    <nav class="mt-7 flex flex-wrap gap-2" aria-label="Filter layanan">
        @foreach ([null => 'Semua layanan', 'travel' => 'Travel / mobil', 'bus' => 'Bus'] as $value => $label)
            <a href="{{ route('catalog', $value ? ['service' => $value] : []) }}"
               class="rounded-full border px-4 py-2 text-sm font-medium {{ $service === $value ? 'border-[#1257E3] bg-[#1257E3] text-white' : 'border-[#dedfd7] bg-white text-[#0B1220]' }}">{{ $label }}</a>
        @endforeach
    </nav>

    <div class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($vehicles as $vehicle)
            <article class="surface overflow-hidden rounded-2xl">
                <a href="{{ route('vehicle.show', $vehicle) }}" class="block h-48 overflow-hidden">@include('customer.partials.vehicle-photo', ['vehicle' => $vehicle])</a>
                <div class="p-5">
                    <p class="text-xs font-medium text-[#5A6475]">{{ $vehicle->vehicleType->service_type === 'bus' ? 'Bus' : 'Travel' }} · {{ $vehicle->vehicleType->name }}</p>
                    <h2 class="mt-1 text-lg font-medium"><a href="{{ route('vehicle.show', $vehicle) }}">{{ $vehicle->name }}</a></h2>
                    <p class="mt-1 text-sm text-[#5A6475]">{{ $vehicle->seatLayoutTemplate?->capacity ?? $vehicle->capacity }} kursi</p>
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach ($vehicle->facilities->take(4) as $facility)
                            <span class="rounded-full bg-[#EEF2F8] px-2.5 py-1 text-xs text-[#0B1220]">{{ $facility->name }}</span>
                        @endforeach
                    </div>
                    <div class="mt-4 flex items-end justify-between gap-3 border-t border-[#e4e5dc] pt-4">
                        <div>
                            <p class="text-xs text-[#5A6475]">Mulai dari</p>
                            <p class="text-lg font-semibold text-[#1257E3]">{{ isset($prices[$vehicle->vehicle_type_id]) ? 'Rp'.number_format($prices[$vehicle->vehicle_type_id], 0, ',', '.') : 'Belum tersedia' }}</p>
                        </div>
                        <a href="{{ route('vehicle.show', $vehicle) }}" class="customer-primary px-4">Lihat detail</a>
                    </div>
                </div>
            </article>
        @empty
            <p class="col-span-full rounded-xl border border-[#dedfd7] bg-white px-6 py-12 text-center text-[#5A6475]">Belum ada kendaraan untuk layanan ini.</p>
        @endforelse
    </div>
</section>
@endsection
