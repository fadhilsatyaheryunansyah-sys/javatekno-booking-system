@extends('layouts.customer')
@section('title', 'Javatekno - Tiket Bus & Travel')
@section('content')
<section class="bg-[#0B1220] text-white">
    <div class="mx-auto max-w-7xl px-4 py-14 lg:px-8 lg:py-20">
        <h1 class="max-w-2xl text-4xl font-semibold tracking-tight lg:text-5xl">Perjalanan bus dan travel, pesan dari mana saja</h1>
        <p class="mt-4 max-w-xl text-[#c7d1cd]">Pilih jadwal dan kursi, bayar online, lalu terima e-ticket.</p>
        <form action="{{ route('search') }}" class="mt-8 grid gap-3 rounded-2xl bg-white p-4 text-[#0B1220] md:grid-cols-[1fr_200px_auto] md:items-end">
            <label class="text-sm font-medium">Rute<select name="route_id" required class="customer-field mt-2">
                <option value="">Pilih rute</option>
                @foreach ($routes as $route)<option value="{{ $route->id }}">{{ $route->name }} ({{ $route->service_type === 'bus' ? 'Bus' : 'Travel' }})</option>@endforeach
            </select></label>
            <label class="text-sm font-medium">Tanggal<input type="date" name="date" required value="{{ now('Asia/Jakarta')->toDateString() }}" class="customer-field mt-2"></label>
            <button class="customer-primary px-6" style="height:46px">Cari jadwal</button>
        </form>
    </div>
</section>
<div class="mx-auto max-w-7xl space-y-14 px-4 py-12 lg:px-8">
    <section>
        <h2 class="text-2xl font-semibold">Layanan kami</h2>
        <div class="mt-5 grid gap-5 md:grid-cols-3">
            <a href="{{ route('rental.index') }}" class="surface rounded-2xl p-6"><h3 class="text-xl font-semibold">Rental Mobil</h3><p class="mt-2 text-[#5A6475]">Sewa lepas kunci per hari, gratis antar ke alamat.</p><p class="mt-4 text-sm font-semibold text-[#1257E3]">Lihat mobil →</p></a>
            @foreach (['bus' => ['Bus Reguler', 'Perjalanan antarkota dengan pilihan nomor kursi.'], 'travel' => ['Travel', 'Armada lebih kecil dengan titik jemput.']] as $service => [$name, $text])
                <a href="{{ route('catalog', ['service' => $service]) }}" class="surface rounded-2xl p-6">
                    <h3 class="text-xl font-semibold">{{ $name }}</h3><p class="mt-2 text-[#5A6475]">{{ $text }}</p><p class="mt-4 text-sm font-semibold text-[#1257E3]">Lihat armada →</p>
                </a>
            @endforeach
        </div>
    </section>
    <section>
        <h2 class="text-2xl font-semibold">Armada pilihan</h2>
        <div class="mt-5 grid gap-5 md:grid-cols-3">
            @forelse ($vehicles as $vehicle)
                <a href="{{ route('vehicle.show', $vehicle) }}" class="surface block overflow-hidden rounded-2xl">
                    <div class="h-44">@include('customer.partials.vehicle-photo', ['vehicle' => $vehicle])</div>
                    <div class="p-5"><h3 class="font-semibold">{{ $vehicle->name }}</h3><p class="mt-1 text-sm text-[#5A6475]">{{ $vehicle->vehicleType->name }} · {{ $vehicle->capacity }} kursi</p><p class="mt-2 text-sm text-[#5A6475]">{{ $vehicle->facilities->pluck('name')->join(' · ') }}</p></div>
                </a>
            @empty
                <p class="text-sm text-[#5A6475]">Belum ada armada tersedia.</p>
            @endforelse
        </div>
    </section>
    <section>
        <h2 class="text-2xl font-semibold">Rute tersedia</h2>
        <div class="mt-5 grid gap-3 md:grid-cols-3">
            @forelse ($routes->take(6) as $route)
                <a href="{{ route('search', ['route_id' => $route->id, 'date' => now('Asia/Jakarta')->toDateString()]) }}" class="surface rounded-xl p-4"><p class="font-semibold">{{ $route->origin }} → {{ $route->destination }}</p><p class="mt-1 text-sm text-[#1257E3]">{{ $route->service_type === 'bus' ? 'Bus' : 'Travel' }} · Cari jadwal</p></a>
            @empty
                <p class="text-sm text-[#5A6475]">Belum ada rute.</p>
            @endforelse
        </div>
    </section>
    <section id="promo"><h2 class="text-2xl font-semibold">Promo</h2>@include('content.cards', ['posts' => $promos, 'empty' => 'Belum ada promo aktif.'])</section>
    <section>
        <h2 class="text-2xl font-semibold">Cara memesan</h2>
        <ol class="mt-5 grid gap-3 md:grid-cols-3">
            @foreach (['Pilih layanan', 'Pilih rute', 'Tentukan jadwal dan kursi', 'Isi data penumpang', 'Lakukan pembayaran', 'Terima e-ticket'] as $step)
                <li class="surface rounded-xl p-4"><span class="mr-2 font-semibold text-[#1257E3]">{{ $loop->iteration }}</span>{{ $step }}</li>
            @endforeach
        </ol>
    </section>
    <section><h2 class="text-2xl font-semibold">Informasi & artikel</h2>@include('content.cards', ['posts' => $articles, 'empty' => 'Belum ada artikel.'])</section>
</div>
<footer id="kontak" class="bg-[#0B1220] text-white">
    <div class="mx-auto grid max-w-7xl gap-6 px-4 py-10 text-sm md:grid-cols-3 lg:px-8">
        <div><p class="font-semibold">JAVATEKNO</p><p class="mt-2 text-[#c7d1cd]">Pemesanan bus dan travel dengan pilih kursi, pembayaran online, dan e-ticket.</p></div>
        <div class="space-y-2"><a class="block" href="{{ route('catalog') }}">Armada</a><a class="block" href="{{ route('promo') }}">Promo</a><a class="block" href="{{ route('booking.lookup') }}">Cek booking</a></div>
        <div class="space-y-2">
            <p class="font-semibold">Hubungi kami</p>
            @if ($wa = config('javatekno.contact.whatsapp'))<a class="block" href="https://wa.me/{{ preg_replace('/\D/', '', $wa) }}">WhatsApp {{ $wa }}</a>@endif
            @foreach (array_filter([config('javatekno.contact.email'), config('javatekno.contact.address')]) as $line)<p>{{ $line }}</p>@endforeach
        </div>
    </div>
</footer>
@endsection
