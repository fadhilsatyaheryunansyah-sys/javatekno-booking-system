@extends('layouts.customer')
@section('title', 'Rental Mobil - Javatekno')
@section('content')
<section class="mx-auto max-w-7xl px-4 py-10 lg:px-8">
    <h1 class="text-3xl font-semibold">Rental Mobil Lepas Kunci</h1>
    <p class="mt-2 text-[#5A6475]">Harga per 24 jam. Gratis antar ke alamat. Wajib memiliki SIM A.</p>
    <div class="mt-6 grid gap-5 md:grid-cols-3">
        @forelse ($vehicles as $vehicle)
            <a href="{{ route('rental.create', $vehicle) }}" class="surface block overflow-hidden rounded-2xl">
                <div class="h-44">@include('customer.partials.vehicle-photo', ['vehicle' => $vehicle])</div>
                <div class="p-5"><h2 class="font-semibold">{{ $vehicle->name }}</h2><p class="text-sm">{{ $vehicle->capacity }} kursi</p><p class="mt-2 font-semibold text-[#1257E3]">Rp{{ number_format($vehicle->rental_price_per_day, 0, ',', '.') }} / hari</p></div>
            </a>
        @empty
            <p>Belum ada mobil yang disewakan.</p>
        @endforelse
    </div>
    <form method="post" action="{{ route('rental.lookup') }}" class="surface mt-10 grid gap-3 rounded-2xl p-5 md:grid-cols-3 md:items-end">
        @csrf
        <label class="text-sm font-semibold">Cek sewa: kode<input name="code" required class="customer-field mt-2" placeholder="RNT-XXXXXXXX"></label>
        <label class="text-sm font-semibold">Nomor WhatsApp<input name="whatsapp_number" required class="customer-field mt-2"></label>
        <button class="customer-primary">Cek status</button>
        @error('code')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
    </form>
</section>
@endsection
