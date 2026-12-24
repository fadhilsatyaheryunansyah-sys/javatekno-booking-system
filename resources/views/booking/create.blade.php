@extends('layouts.customer')
@section('title', 'Pilih Kursi - Javatekno')
@section('progress')
    <span class="journey-step done"><span class="journey-index">✓</span>Cari jadwal</span>
    <span class="h-px w-8 bg-[#ccd1cb]"></span>
    <span class="journey-step active"><span class="journey-index">2</span>Pilih kursi</span>
    <span class="h-px w-8 bg-[#ccd1cb]"></span>
    <span class="journey-step"><span class="journey-index">3</span>Pembayaran</span>
@endsection
@section('content')
<section class="mx-auto max-w-7xl px-4 py-8 lg:px-8 lg:py-12">
    <a href="{{ route('search') }}" class="inline-flex items-center gap-2 text-sm font-bold text-[#66736f]">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 12H4m0 0 6-6m-6 6 6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Kembali ke jadwal
    </a>

    <div class="mt-5 grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <form method="post" action="{{ route('booking.store', $schedule) }}" class="surface rounded-2xl">
            @csrf
            <input type="hidden" name="vehicle_id" value="{{ $vehicle->id }}">
            <header class="surface-header">
                <div>
                    <p class="text-xs font-black uppercase tracking-wider text-[#66736f]">Detail pemesan</p>
                    <h1 class="mt-1 text-2xl font-black tracking-tight">Siapa yang berangkat?</h1>
                </div>
            </header>
            <div class="grid gap-5 p-5 md:grid-cols-2 lg:p-6">
                <label class="text-sm font-black">Nama lengkap
                    <input name="customer_name" value="{{ old('customer_name') }}" required class="customer-field mt-2" placeholder="Nama sesuai identitas">
                </label>
                <label class="text-sm font-black">Nomor WhatsApp
                    <input name="whatsapp_number" value="{{ old('whatsapp_number') }}" required class="customer-field mt-2" placeholder="Contoh: 628123456789">
                </label>
                @if ($schedule->route->service_type === 'travel')
                    <label class="text-sm font-black md:col-span-2">Titik penjemputan
                        <select name="pickup_point_id" class="customer-field mt-2">
                            <option value="">Pilih titik penjemputan</option>
                            @foreach ($schedule->route->pickupPoints as $point)
                                <option value="{{ $point->id }}" @selected((string) old('pickup_point_id') === (string) $point->id)>{{ $point->name }} · {{ $point->address }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
            </div>

            <div class="border-t border-[#e4e5dc] p-5 lg:p-6">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wider text-[#66736f]">Layout kendaraan</p>
                        <h2 class="mt-1 text-xl font-black">Pilih kursi</h2>
                    </div>
                    <div class="hidden items-center gap-4 text-xs font-bold text-[#66736f] sm:flex">
                        <span class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm border border-[#ccd1cb] bg-white"></span>Tersedia</span>
                        <span class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-[#e66a3c]"></span>Dipilih</span>
                    </div>
                </div>

                <fieldset class="mt-5">
                    <legend class="sr-only">Pilihan kursi</legend>
                    <div class="mx-auto max-w-md rounded-2xl border border-[#dfe2da] bg-[#f9f8f3] p-5">
                        <div class="mb-5 flex justify-center">
                            <span class="rounded-md border border-[#ccd1cb] bg-white px-4 py-1.5 text-xs font-black text-[#66736f]">BAGIAN DEPAN</span>
                        </div>
                        <div class="grid grid-cols-4 gap-2.5">
                            @foreach ($vehicle->seatLayoutTemplate?->seats ?? [] as $seat)
                                @if ($seat->active)
                                    <label class="seat-option">
                                        <input type="checkbox" name="seat_ids[]" value="{{ $seat->id }}" @if(in_array((string) $seat->id, array_map('strval', old('seat_ids', [])), true)) checked @endif>
                                        <span>{{ $seat->seat_code }}</span>
                                    </label>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </fieldset>
            </div>
            <footer class="border-t border-[#e4e5dc] p-5 lg:p-6">
                <button type="submit" class="customer-primary w-full sm:w-auto">Lanjut ke pembayaran</button>
            </footer>
        </form>

        <aside class="h-fit rounded-2xl bg-[#173f35] p-5 text-white xl:sticky xl:top-28">
            <p class="text-xs font-black uppercase tracking-wider text-[#f3a982]">Ringkasan perjalanan</p>
            <h2 class="mt-2 text-xl font-black">{{ $schedule->route->name }}</h2>
            <div class="mt-5 border-t border-white/15 pt-5">
                <p class="text-sm text-[#c7d1cd]">Berangkat</p>
                <p class="mt-1 font-black">{{ $schedule->departure_at->timezone('Asia/Jakarta')->translatedFormat('l, d M Y') }}</p>
                <p class="mt-1 text-lg font-black">{{ $schedule->departure_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</p>
            </div>
            <div class="mt-5 border-t border-white/15 pt-5">
                <p class="text-sm text-[#c7d1cd]">Kendaraan</p>
                <p class="mt-1 font-black">{{ $vehicle->name }}</p>
                <p class="mt-1 text-sm">{{ $vehicle->seatLayoutTemplate?->capacity ?? $vehicle->capacity }} kursi</p>
            </div>
        </aside>
    </div>
</section>
@endsection
