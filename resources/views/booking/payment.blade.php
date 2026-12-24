@extends('layouts.customer')
@section('title', 'Pembayaran - Javatekno')
@section('progress')
    <span class="journey-step done"><span class="journey-index">✓</span>Cari jadwal</span>
    <span class="h-px w-8 bg-[#ccd1cb]"></span>
    <span class="journey-step done"><span class="journey-index">✓</span>Pilih kursi</span>
    <span class="h-px w-8 bg-[#ccd1cb]"></span>
    <span class="journey-step active"><span class="journey-index">3</span>Pembayaran</span>
@endsection
@section('content')
<section class="mx-auto max-w-7xl px-4 py-8 lg:px-8 lg:py-12">
    <div class="mb-7">
        <p class="text-sm font-bold text-[#66736f]">Selesaikan dalam 1 jam</p>
        <h1 class="mt-2 text-3xl font-black tracking-tight lg:text-4xl">Pembayaran booking</h1>
    </div>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-5">
            <section class="surface rounded-2xl">
                <header class="surface-header">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wider text-[#66736f]">Verifikasi kontak</p>
                        <h2 class="mt-1 text-xl font-black">Nomor WhatsApp</h2>
                    </div>
                    @if ($booking->customer->whatsapp_verified_at)
                        <span class="rounded-full bg-[#edf7f1] px-3 py-1 text-xs font-black text-[#285c49]">TERVERIFIKASI</span>
                    @else
                        <span class="rounded-full bg-[#fff3ed] px-3 py-1 text-xs font-black text-[#783620]">BELUM TERVERIFIKASI</span>
                    @endif
                </header>
                <div class="grid gap-4 p-5 md:grid-cols-[minmax(0,1fr)_170px] lg:p-6">
                    <div>
                        <p class="text-sm text-[#66736f]">Kode OTP dikirim ke</p>
                        <p class="mt-1 font-black">{{ $booking->customer->whatsapp_number }}</p>
                    </div>
                    <form method="post" action="{{ route('booking.otp.request', $booking) }}">
                        @csrf
                        <input type="hidden" name="whatsapp_number" value="{{ $booking->customer->whatsapp_number }}">
                        <button type="submit" class="secondary-button w-full">Minta OTP</button>
                    </form>
                    @if (session('otp_code_demo'))
                        <div class="md:col-span-2 rounded-lg border border-[#b8cbd1] bg-[#f1f7f8] px-4 py-3 text-sm">
                            Mode demo: kode OTP <strong class="font-mono text-base">{{ session('otp_code_demo') }}</strong>
                        </div>
                    @endif
                    <form method="post" action="{{ route('booking.otp.verify', $booking) }}" class="md:col-span-2 grid gap-3 sm:grid-cols-[minmax(0,1fr)_170px]">
                        @csrf
                        <input name="otp" inputmode="numeric" maxlength="6" required class="customer-field" placeholder="Masukkan 6 digit OTP">
                        <button type="submit" class="customer-primary">Verifikasi</button>
                    </form>
                </div>
            </section>

            <section class="surface rounded-2xl">
                <header class="surface-header">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wider text-[#66736f]">Metode pembayaran</p>
                        <h2 class="mt-1 text-xl font-black">Pilih cara bayar</h2>
                    </div>
                </header>
                <form method="post" action="{{ route('booking.pay', $booking) }}" class="p-5 lg:p-6">
                    @csrf
                    <div class="grid gap-4 md:grid-cols-2">
                        <label class="text-sm font-black">Jenis pembayaran
                            <select name="payment_type" class="customer-field mt-2">
                                <option value="full">Pembayaran penuh</option>
                                <option value="dp">Down Payment / DP</option>
                                <option value="cash">Tunai</option>
                            </select>
                        </label>
                        <label class="text-sm font-black">Metode
                            <select name="method" class="customer-field mt-2">
                                <option value="gateway">Payment gateway</option>
                                <option value="cash">Bayar tunai</option>
                            </select>
                        </label>
                    </div>
                    <button type="submit" class="customer-primary mt-5 w-full md:w-auto">Proses pembayaran</button>
                </form>
            </section>
        </div>

        <aside class="h-fit rounded-2xl border border-[#dedfd7] bg-[#fcfbf7] p-5 xl:sticky xl:top-28">
            <p class="text-xs font-black uppercase tracking-wider text-[#66736f]">Ringkasan booking</p>
            <div class="mt-4 flex items-start justify-between gap-3 border-b border-[#e4e5dc] pb-4">
                <div>
                    <p class="text-sm text-[#66736f]">Kode booking</p>
                    <p class="mt-1 font-mono text-lg font-black">{{ $booking->booking_code ?? 'MENUNGGU' }}</p>
                </div>
                <span class="rounded-full bg-[#fff3ed] px-3 py-1 text-xs font-black uppercase text-[#783620]">{{ $booking->status }}</span>
            </div>
            <div class="border-b border-[#e4e5dc] py-4">
                <p class="text-sm text-[#66736f]">Perjalanan</p>
                <p class="mt-1 font-black">{{ $booking->schedule->route->name }}</p>
                <p class="mt-1 text-sm">{{ $booking->schedule->departure_at->timezone('Asia/Jakarta')->format('d M Y · H:i') }} WIB</p>
            </div>
            <div class="border-b border-[#e4e5dc] py-4">
                <p class="text-sm text-[#66736f]">Kendaraan</p>
                <p class="mt-1 font-black">{{ $booking->vehicle->name }}</p>
            </div>
            <div class="flex items-end justify-between gap-4 pt-5">
                <p class="text-sm font-bold text-[#66736f]">Total</p>
                <p class="text-2xl font-black text-[#c9532d]">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</p>
            </div>
        </aside>
    </div>
</section>
@endsection
