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
@php($taken = array_map('strval', $takenSeatIds))
<section class="mx-auto max-w-7xl px-4 py-8 lg:px-8 lg:py-12">
    <a href="{{ route('search') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#5A6475]">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 12H4m0 0 6-6m-6 6 6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Kembali ke jadwal
    </a>

    <div class="mt-5 grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <form method="post" action="{{ route('booking.store', $schedule) }}" class="surface rounded-2xl">
            @csrf
            <input type="hidden" name="vehicle_id" value="{{ $vehicle->id }}">
            <header class="surface-header">
                <div>
                    <p class="text-xs font-medium text-[#5A6475]">Data penumpang</p>
                    <h1 class="mt-1 text-2xl font-medium tracking-tight">Siapa yang berangkat?</h1>
                </div>
            </header>
            <div class="grid gap-5 p-5 md:grid-cols-2 lg:p-6">
                <label class="text-sm font-medium">Nama lengkap
                    <input name="customer_name" value="{{ old('customer_name') }}" required class="customer-field mt-2" placeholder="Nama sesuai KTP">
                </label>
                <label class="text-sm font-medium">Nomor KTP
                    <input name="id_number" value="{{ old('id_number') }}" required inputmode="numeric" maxlength="16" pattern="[0-9]{16}" class="customer-field mt-2 font-mono" placeholder="16 digit">
                    <span class="mt-1 block text-xs font-normal text-[#5A6475]">Dipakai untuk data penumpang, disimpan terenkripsi.</span>
                </label>
                <label class="text-sm font-medium">Nomor WhatsApp aktif
                    <input name="whatsapp_number" value="{{ old('whatsapp_number') }}" required class="customer-field mt-2" placeholder="Contoh: 628123456789">
                    <span class="mt-1 block text-xs font-normal text-[#5A6475]">Kode OTP dan tiket dikirim ke nomor ini.</span>
                </label>
                <label class="text-sm font-medium">Email <span class="font-normal text-[#5A6475]">(opsional)</span>
                    <input type="email" name="contact_email" value="{{ old('contact_email') }}" class="customer-field mt-2" placeholder="nama@contoh.com">
                </label>
                @if ($schedule->route->service_type === 'travel')
                    <label class="text-sm font-medium md:col-span-2">Titik penjemputan
                        <select name="pickup_point_id" class="customer-field mt-2">
                            <option value="">Pilih titik penjemputan</option>
                            @foreach ($schedule->route->pickupPoints as $point)
                                <option value="{{ $point->id }}" @selected((string) old('pickup_point_id') === (string) $point->id)>{{ $point->name }} · {{ $point->address }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm font-medium">Alamat jemput lengkap <span class="font-normal text-[#5A6475]">(opsional)</span>
                        <textarea name="pickup_address" rows="2" class="customer-field mt-2" placeholder="Jalan, nomor, patokan">{{ old('pickup_address') }}</textarea>
                    </label>
                    <label class="text-sm font-medium">Alamat tujuan / antar di {{ $schedule->route->destination }} <span class="font-normal text-[#5A6475]">(opsional)</span>
                        <textarea name="dropoff_address" rows="2" class="customer-field mt-2" placeholder="Jalan, nomor, patokan">{{ old('dropoff_address') }}</textarea>
                    </label>
                @else
                    <p class="rounded-lg bg-[#EEF2F8] px-4 py-3 text-sm text-[#5A6475] md:col-span-2">Bus berangkat dari terminal keberangkatan {{ $schedule->route->origin }} dan tiba di {{ $schedule->route->destination }}.</p>
                @endif
                <label class="text-sm font-medium md:col-span-2">Catatan <span class="font-normal text-[#5A6475]">(opsional)</span>
                    <textarea name="notes" rows="2" class="customer-field mt-2" placeholder="Contoh: membawa bagasi besar, kursi roda lipat">{{ old('notes') }}</textarea>
                </label>
            </div>

            <div class="border-t border-[#e4e5dc] p-5 lg:p-6">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-medium text-[#5A6475]">Layout kendaraan</p>
                        <h2 class="mt-1 text-xl font-medium">Pilih kursi</h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-4 text-xs text-[#5A6475]">
                        <span class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm border border-[#ccd1cb] bg-white"></span>Tersedia</span>
                        <span class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-[#1257E3]"></span>Dipilih</span>
                        <span class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-[#d9dce3]"></span>Sudah dipesan</span>
                        <span class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm" style="background:#f6d58e"></span>Ditahan</span>
                        <span class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm border border-[#ccd1cb]" style="opacity:.35"></span>Tidak tersedia</span>
                    </div>
                </div>

                <fieldset class="mt-5">
                    <legend class="sr-only">Pilihan kursi</legend>
                    @include('booking.partials-seat-map')
                </fieldset>
            </div>
            <footer class="border-t border-[#e4e5dc] p-5 lg:p-6">
                @if (config('javatekno.captcha'))
                    <label class="mb-4 block text-sm font-semibold">{{ \App\Support\Captcha::question() }}
                        <input name="captcha" required inputmode="numeric" autocomplete="off" class="customer-field mt-2">
                    </label>
                    @error('captcha')<p class="mb-3 text-sm text-red-700">{{ $message }}</p>@enderror
                @endif
                <input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px">
                <button type="submit" class="customer-primary w-full sm:w-auto">Lanjut ke pembayaran</button>
            </footer>
        </form>

        <aside class="h-fit rounded-[20px] bg-[#1257E3] p-5 text-white xl:sticky xl:top-28">
            <p class="text-xs font-medium text-[#EDF4FF]">Ringkasan perjalanan</p>
            <h2 class="mt-2 text-xl font-medium">{{ $schedule->route->name }}</h2>
            <div class="mt-5 border-t border-white/15 pt-5">
                <p class="text-sm text-[#c7d1cd]">Berangkat</p>
                <p class="mt-1 font-semibold">{{ $schedule->departure_at->timezone('Asia/Jakarta')->translatedFormat('l, d M Y') }}</p>
                <p class="mt-1 text-lg font-semibold">{{ $schedule->departure_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</p>
            </div>
            <div class="mt-5 border-t border-white/15 pt-5">
                <p class="text-sm text-[#c7d1cd]">Kendaraan</p>
                <p class="mt-1 font-semibold">{{ $vehicle->name }}</p>
                <p class="mt-1 text-sm">{{ $vehicle->seatLayoutTemplate?->capacity ?? $vehicle->capacity }} kursi · {{ count($taken) }} terisi</p>
                @if ($vehicle->facilities->isNotEmpty())
                    <p class="mt-2 text-sm text-[#EDF4FF]">{{ $vehicle->facilities->pluck('name')->join(' · ') }}</p>
                @endif
                <a href="{{ route('vehicle.show', $vehicle) }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm underline">Lihat detail kendaraan</a>
            </div>
            <div class="mt-5 border-t border-white/15 pt-5">
                <p class="text-sm text-[#c7d1cd]">Rincian biaya</p>
                <dl class="mt-2 space-y-1 text-sm">
                    <div class="flex justify-between"><dt>Harga per kursi</dt><dd id="price-per-seat" data-price="{{ (int) $pricePerSeat }}">{{ $pricePerSeat ? 'Rp'.number_format($pricePerSeat, 0, ',', '.') : 'Belum tersedia' }}</dd></div>
                    <div class="flex justify-between"><dt>Kursi dipilih</dt><dd id="seat-count">0</dd></div>
                    <div class="flex justify-between gap-3"><dt>Nomor kursi</dt><dd id="seat-list">-</dd></div>
                    <div class="flex justify-between border-t border-white/15 pt-2 text-lg font-semibold"><dt>Total</dt><dd id="seat-total">Rp0</dd></div>
                </dl>
            </div>
        </aside>
    </div>
</section>
<script>
    (function () {
        var price = parseInt(document.getElementById('price-per-seat').dataset.price, 10) || 0;
        var boxes = document.querySelectorAll('input[name="seat_ids[]"]');
        function update() {
            var count = Array.prototype.filter.call(boxes, function (b) { return b.checked && !b.disabled; }).length;
            document.getElementById('seat-count').textContent = count;
            document.getElementById('seat-list').textContent = Array.prototype.filter.call(boxes, function (b) { return b.checked && !b.disabled; }).map(function (b) { return b.dataset.code; }).join(', ') || '-';
            document.getElementById('seat-total').textContent = 'Rp' + (count * price).toLocaleString('id-ID');
        }
        boxes.forEach(function (b) { b.addEventListener('change', update); });
        update();
    })();
</script>
@endsection
