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
        <p class="text-sm text-[#5A6475]">Selesaikan dalam 1 jam</p>
        <h1 class="mt-2 text-3xl font-medium tracking-tight lg:text-4xl">Pembayaran booking</h1>
    </div>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-5">
            @if ($booking->status === 'confirmed')
            <section class="surface rounded-2xl p-5 lg:p-6">
                <h2 class="text-xl font-medium">{{ $remaining > 0 ? 'DP diterima, tiket terbit' : 'Pembayaran diterima, tiket terbit' }}</h2>
                <p class="mt-2">Kode booking <strong class="font-mono">{{ $booking->booking_code }}</strong></p>
                <dl class="mt-4 grid grid-cols-3 gap-3 text-sm">
                    <div><dt class="text-[#5A6475]">Total</dt><dd class="font-semibold">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</dd></div>
                    <div><dt class="text-[#5A6475]">Terbayar</dt><dd class="font-semibold">Rp{{ number_format($paid, 0, ',', '.') }}</dd></div>
                    <div><dt class="text-[#5A6475]">Sisa</dt><dd class="font-semibold {{ $remaining > 0 ? 'text-[#C5221F]' : 'text-[#176B39]' }}">Rp{{ number_format($remaining, 0, ',', '.') }}</dd></div>
                </dl>
            </section>
            @if ($remaining > 0)
            <section class="surface rounded-2xl p-5 lg:p-6">
                <h2 class="text-xl font-medium">Pelunasan</h2>
                <p class="mt-2 text-sm text-[#5A6475]">
                    Lunasi sisa Rp{{ number_format($remaining, 0, ',', '.') }}
                    @if ($booking->dp_due_at) sebelum {{ $booking->dp_due_at->timezone('Asia/Jakarta')->format('d M Y · H:i') }} WIB, jika tidak booking dibatalkan otomatis dan DP dikembalikan penuh @endif.
                    Check-in baru bisa dilakukan setelah lunas.
                </p>
                @if ($waiting && ! empty($waiting->provider_payload['redirect_url']))
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="{{ $waiting->provider_payload['redirect_url'] }}" target="_blank" rel="noopener" class="primary-button">Lanjutkan ke Midtrans</a>
                        <a href="{{ route('booking.payment', $booking) }}" class="secondary-button">Periksa status pembayaran</a>
                    </div>
                @elseif ($cashPending)
                    <p class="mt-4 rounded-lg border border-[#b8cbd1] bg-[#f1f7f8] px-4 py-3 text-sm">Pelunasan tunai menunggu konfirmasi Super Admin di loket.</p>
                @else
                    <form method="post" action="{{ route('booking.settle', $booking) }}" class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                        @csrf
                        <select name="method" class="customer-field">
                            <option value="gateway">Payment gateway</option>
                            <option value="cash">Bayar tunai</option>
                        </select>
                        <button type="submit" class="customer-primary">Bayar sisa Rp{{ number_format($remaining, 0, ',', '.') }}</button>
                    </form>
                    @if (session('snap_redirect_url'))
                        <a href="{{ session('snap_redirect_url') }}" target="_blank" rel="noopener" class="primary-button mt-3 inline-block">Buka halaman Midtrans</a>
                    @endif
                @endif
            </section>
            @endif
            @else
            @if ($waiting && ! empty($waiting->provider_payload['redirect_url']))
            <section class="surface rounded-2xl p-5 lg:p-6">
                <h2 class="text-xl font-medium">Menunggu pembayaran</h2>
                <p class="mt-2 text-sm text-[#5A6475]">Transaksi {{ $waiting->provider_reference }} belum dibayar. Selesaikan di halaman Midtrans, lalu kembali ke sini dan periksa status.</p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <a href="{{ $waiting->provider_payload['redirect_url'] }}" target="_blank" rel="noopener" class="primary-button">Lanjutkan ke Midtrans</a>
                    <a href="{{ route('booking.payment', $booking) }}" class="secondary-button">Periksa status pembayaran</a>
                </div>
            </section>
            @endif
            <section class="surface rounded-2xl">
                <header class="surface-header">
                    <div>
                        <p class="text-xs font-medium text-[#5A6475]">Verifikasi kontak</p>
                        <h2 class="mt-1 text-xl font-medium">Nomor WhatsApp</h2>
                    </div>
                    @if ($booking->customer->whatsapp_verified_at)
                        <span class="rounded-full bg-[#DFF5E4] px-3 py-1 text-xs font-medium text-[#176B39]">Terverifikasi</span>
                    @else
                        <span class="rounded-full bg-[#FDE7E5] px-3 py-1 text-xs font-medium text-[#C5221F]">Belum terverifikasi</span>
                    @endif
                </header>
                <div class="grid gap-4 p-5 md:grid-cols-[minmax(0,1fr)_170px] lg:p-6">
                    <div>
                        <p class="text-sm text-[#5A6475]">Kode OTP dikirim ke</p>
                        <p class="mt-1 font-semibold">{{ $booking->customer->whatsapp_number }}</p>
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
                        <p class="text-xs font-medium text-[#5A6475]">Metode pembayaran</p>
                        <h2 class="mt-1 text-xl font-medium">Pilih cara bayar</h2>
                    </div>
                </header>
                <form method="post" action="{{ route('booking.pay', $booking) }}" class="p-5 lg:p-6">
                    @csrf
                    <div class="grid gap-4 md:grid-cols-2">
                        <label class="text-sm font-medium">Jenis pembayaran
                            <select name="payment_type" class="customer-field mt-2">
                                <option value="full">Pembayaran penuh</option>
                                <option value="dp">Down Payment / DP</option>
                                <option value="cash">Tunai</option>
                            </select>
                        </label>
                        <label class="text-sm font-medium">Metode
                            <select name="method" class="customer-field mt-2">
                                <option value="gateway">Payment gateway</option>
                                <option value="cash">Bayar tunai</option>
                            </select>
                        </label>
                    </div>
                    <button type="submit" class="customer-primary mt-5 w-full md:w-auto">Proses pembayaran</button>
                </form>
                @if (session('snap_redirect_url'))
                    <div class="border-t border-[#0B1220]/8 px-5 pb-5 lg:px-6">
                        <a href="{{ session('snap_redirect_url') }}" target="_blank" rel="noopener" class="primary-button w-full md:w-auto">
                            Buka halaman Midtrans
                        </a>
                    </div>
                @endif
            </section>
            @endif
            @if ($canCancel)
            <section class="surface rounded-2xl p-5 lg:p-6">
                <h2 class="text-lg font-medium">Batalkan booking</h2>
                <p class="mt-2 text-sm text-[#5A6475]">
                    Bisa dibatalkan sampai {{ $cancelDeadline->timezone('Asia/Jakarta')->format('d M Y · H:i') }} WIB (2 jam sebelum berangkat).
                    @if ($quote['paid'] > 0)
                        Sudah dibayar Rp{{ number_format($quote['paid'], 0, ',', '.') }}; potongan {{ round(config('javatekno.cancel_penalty') * 100) }}% dari total
                        (Rp{{ number_format($quote['penalty'], 0, ',', '.') }}), refund Rp{{ number_format($quote['refund'], 0, ',', '.') }}.
                    @else
                        Belum ada pembayaran, tidak ada biaya pembatalan.
                    @endif
                </p>
                <form method="post" action="{{ route('booking.cancel.own', $booking) }}" class="mt-4"
                      onsubmit="return confirm('Yakin ingin membatalkan booking ini?')">
                    @csrf
                    <button type="submit" class="secondary-button">Batalkan booking</button>
                </form>
            </section>
            @endif
        </div>

        <aside class="h-fit rounded-2xl border border-[#dedfd7] bg-[#fcfbf7] p-5 xl:sticky xl:top-28">
            <p class="text-xs font-medium text-[#5A6475]">Ringkasan booking</p>
            <div class="mt-4 flex items-start justify-between gap-3 border-b border-[#e4e5dc] pb-4">
                <div>
                    <p class="text-sm text-[#5A6475]">Kode booking</p>
                    <p class="mt-1 font-mono text-lg font-semibold">{{ $booking->booking_code ?? 'MENUNGGU' }}</p>
                </div>
                <span class="rounded-full bg-[#FDE7E5] px-3 py-1 text-xs font-medium text-[#C5221F]">{{ $booking->status }}</span>
            </div>
            <div class="border-b border-[#e4e5dc] py-4">
                <p class="text-sm text-[#5A6475]">Perjalanan</p>
                <p class="mt-1 font-semibold">{{ $booking->schedule->route->name }}</p>
                <p class="mt-1 text-sm">{{ $booking->schedule->departure_at->timezone('Asia/Jakarta')->format('d M Y · H:i') }} WIB</p>
                @if ($booking->pickupPoint?->latitude)
                    <a class="mt-2 inline-block text-sm underline" target="_blank" rel="noopener" href="https://www.google.com/maps?q={{ $booking->pickupPoint->latitude }},{{ $booking->pickupPoint->longitude }}">Lihat titik jemput: {{ $booking->pickupPoint->name }}</a>
                @endif
            </div>
            <div class="border-b border-[#e4e5dc] py-4">
                <p class="text-sm text-[#5A6475]">Kendaraan</p>
                <p class="mt-1 font-semibold">{{ $booking->vehicle->name }}</p>
            </div>
            <div class="flex items-end justify-between gap-4 pt-5">
                <p class="text-sm font-medium text-[#5A6475]">Total</p>
                <p class="text-2xl font-semibold text-[#1257E3]">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</p>
            </div>
        </aside>
    </div>
</section>
@endsection
