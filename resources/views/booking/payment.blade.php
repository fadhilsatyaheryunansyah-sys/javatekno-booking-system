@extends('layouts.customer')
@section('title', 'Status Pemesanan - Javatekno')
@section('progress')
    <span class="journey-step done"><span class="journey-index">✓</span>Cari jadwal</span>
    <span class="h-px w-8 bg-[#ccd1cb]"></span>
    <span class="journey-step done"><span class="journey-index">✓</span>Pilih kursi</span>
    <span class="h-px w-8 bg-[#ccd1cb]"></span>
    <span class="journey-step active"><span class="journey-index">3</span>Pembayaran</span>
@endsection
@section('content')
@php
    $money = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
    $status = $booking->status;
    $closed = in_array($status, ['cancelled', 'expired', 'completed'], true);
    $badge = [
        'confirmed' => 'bg-[#DFF5E4] text-[#176B39]', 'completed' => 'bg-[#DFF5E4] text-[#176B39]',
        'pending_payment' => 'bg-[#FFF1D6] text-[#8A5A00]', 'draft' => 'bg-[#FFF1D6] text-[#8A5A00]',
        'cancelled' => 'bg-[#FDE7E5] text-[#C5221F]', 'expired' => 'bg-[#FDE7E5] text-[#C5221F]',
    ][$status] ?? 'bg-[#EEF2F8] text-[#5A6475]';
    $ticket = $booking->ticket;
    $steps = [
        ['Dipesan', true],
        [$status === 'confirmed' && $remaining > 0 ? 'DP dibayar' : 'Dibayar', $paid > 0],
        ['Tiket terbit', (bool) $ticket],
        ['Check-in', (bool) $ticket?->checked_in_at],
    ];
    $seatCount = max(1, $seatCodes->count());
    $unitPrice = (int) round($booking->total_amount / $seatCount);
    $allowDp = ! $booking->schedule->departure_at->lte(now()->addHours(24));
@endphp
<section class="mx-auto max-w-7xl px-4 py-8 lg:px-8 lg:py-12">
    <div class="mb-7 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm text-[#5A6475]">
                @if ($status === 'pending_payment' && $booking->payment_expires_at)
                    Selesaikan sebelum {{ $booking->payment_expires_at->timezone('Asia/Jakarta')->format('d M Y · H:i') }} WIB
                @else
                    Kode booking {{ $booking->booking_code ?? '(menunggu verifikasi)' }}
                @endif
            </p>
            <h1 class="mt-2 text-3xl font-medium tracking-tight lg:text-4xl">{{ in_array($status, ['draft', 'pending_payment'], true) ? 'Pembayaran booking' : 'Status pemesanan' }}</h1>
        </div>
        <span class="rounded-full px-4 py-1.5 text-sm font-medium {{ $badge }}">{{ $booking->statusLabel() }}</span>
    </div>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-5">
            @if ($closed)
                <section class="surface rounded-2xl p-5 lg:p-6">
                    <h2 class="text-xl font-medium">{{ $status === 'cancelled' ? 'Booking dibatalkan' : ($status === 'expired' ? 'Booking kedaluwarsa' : 'Perjalanan selesai') }}</h2>
                    <p class="mt-2 text-sm text-[#5A6475]">
                        @if ($status === 'cancelled')
                            Dibatalkan pada {{ $booking->cancelled_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB. Jika ada pembayaran yang masuk, refund diproses sesuai kebijakan dan Anda diberi tahu lewat WhatsApp.
                        @elseif ($status === 'expired')
                            Batas waktu pembayaran terlewati sehingga kursi dilepas. Silakan buat pemesanan baru.
                        @else
                            Terima kasih telah bepergian bersama Javatekno.
                        @endif
                    </p>
                </section>
            @else
                <ol class="surface grid grid-cols-4 gap-2 rounded-2xl p-4" aria-label="Tahapan pemesanan">
                    @foreach ($steps as $i => [$label, $done])
                        <li class="text-center">
                            <span class="mx-auto grid h-8 w-8 place-items-center rounded-full text-sm font-semibold {{ $done ? 'bg-[#1257E3] text-white' : 'bg-[#EEF2F8] text-[#7C8799]' }}">{{ $done ? '✓' : $i + 1 }}</span>
                            <p class="mt-2 text-xs {{ $done ? 'font-medium text-[#0B1220]' : 'text-[#5A6475]' }}">{{ $label }}</p>
                        </li>
                    @endforeach
                </ol>
            @endif

            @if ($status === 'confirmed')
                <section class="surface rounded-2xl p-5 lg:p-6">
                    <h2 class="text-xl font-medium">{{ $remaining > 0 ? 'DP diterima, tiket terbit' : 'Pembayaran diterima, tiket terbit' }}</h2>
                    <p class="mt-2">Kode booking <strong class="font-mono">{{ $booking->booking_code }}</strong></p>
                    <dl class="mt-4 grid grid-cols-3 gap-3 text-sm">
                        <div><dt class="text-[#5A6475]">Total</dt><dd class="font-semibold">{{ $money($booking->total_amount) }}</dd></div>
                        <div><dt class="text-[#5A6475]">Terbayar</dt><dd class="font-semibold">{{ $money($paid) }}</dd></div>
                        <div><dt class="text-[#5A6475]">Sisa</dt><dd class="font-semibold {{ $remaining > 0 ? 'text-[#C5221F]' : 'text-[#176B39]' }}">{{ $money($remaining) }}</dd></div>
                    </dl>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="{{ route('booking.ticket', $booking) }}" class="primary-button">Lihat tiket digital</a>
                        <a href="{{ route('booking.invoice', $booking) }}" class="secondary-button">Lihat invoice</a>
                    </div>
                </section>

                @if ($remaining > 0)
                    <section class="surface rounded-2xl p-5 lg:p-6">
                        <h2 class="text-xl font-medium">Pelunasan</h2>
                        <p class="mt-2 text-sm text-[#5A6475]">
                            Lunasi sisa {{ $money($remaining) }}
                            @if ($booking->dp_due_at) sebelum {{ $booking->dp_due_at->timezone('Asia/Jakarta')->format('d M Y · H:i') }} WIB, jika tidak booking dibatalkan otomatis dan DP dikembalikan penuh @endif.
                            Check-in baru bisa dilakukan setelah lunas.
                        </p>
                        @if ($waiting && ! empty($waiting->provider_payload['redirect_url']))
                            <div class="mt-4 flex flex-wrap gap-3">
                                <a href="{{ $waiting->provider_payload['redirect_url'] }}" target="_blank" rel="noopener" class="primary-button">Lanjutkan ke Midtrans</a>
                                <a href="{{ route('booking.payment', $booking) }}" class="secondary-button">Periksa status pembayaran</a>
                            </div>
                        @elseif (! $manualPending)
                            <form method="post" action="{{ route('booking.settle', $booking) }}" class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                                @csrf
                                <select name="method" class="customer-field">
                                    <option value="gateway">Payment gateway</option>
                                    <option value="transfer">Transfer bank (unggah bukti)</option>
                                    <option value="cash">Bayar tunai di loket</option>
                                </select>
                                <button type="submit" class="customer-primary">Bayar sisa {{ $money($remaining) }}</button>
                            </form>
                            @if (session('snap_redirect_url'))
                                <a href="{{ session('snap_redirect_url') }}" target="_blank" rel="noopener" class="primary-button mt-3 inline-block">Buka halaman Midtrans</a>
                            @endif
                        @endif
                    </section>
                    @if ($manualPending)
                        @include('booking.partials.manual-payment', ['payment' => $manualPending])
                    @endif
                @endif
            @elseif (! $closed)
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
                @if ($manualPending)
                    @include('booking.partials.manual-payment', ['payment' => $manualPending])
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
                                    <option value="full">Pembayaran penuh · {{ $money($booking->total_amount) }}</option>
                                    @if ($allowDp)
                                        <option value="dp">DP {{ round(config('javatekno.dp_percentage') * 100) }}% · {{ $money((int) round($booking->total_amount * config('javatekno.dp_percentage'))) }}</option>
                                    @endif
                                </select>
                                @unless ($allowDp)<span class="mt-1 block text-xs font-normal text-[#5A6475]">DP tidak tersedia untuk keberangkatan kurang dari 24 jam.</span>@endunless
                            </label>
                            <label class="text-sm font-medium">Metode
                                <select name="method" class="customer-field mt-2">
                                    <option value="gateway">Payment gateway (QRIS, VA, e-wallet)</option>
                                    <option value="transfer">Transfer bank manual (unggah bukti)</option>
                                    <option value="cash">Bayar tunai di loket</option>
                                </select>
                            </label>
                        </div>
                        <button type="submit" class="customer-primary mt-5 w-full md:w-auto">Proses pembayaran</button>
                    </form>
                    @if (session('snap_redirect_url'))
                        <div class="border-t border-[#0B1220]/8 px-5 pb-5 lg:px-6">
                            <a href="{{ session('snap_redirect_url') }}" target="_blank" rel="noopener" class="primary-button w-full md:w-auto">Buka halaman Midtrans</a>
                        </div>
                    @endif
                </section>
            @endif

            @if ($payments->isNotEmpty())
                <section class="surface rounded-2xl p-5 lg:p-6">
                    <h2 class="text-lg font-medium">Riwayat pembayaran</h2>
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="text-xs text-[#5A6475]"><tr><th class="py-2 pr-3 font-medium">Waktu</th><th class="py-2 pr-3 font-medium">Jenis</th><th class="py-2 pr-3 font-medium">Metode</th><th class="py-2 pr-3 text-right font-medium">Jumlah</th><th class="py-2 font-medium">Status</th></tr></thead>
                            <tbody>
                                @foreach ($payments as $payment)
                                    <tr class="border-t border-[#e4e5dc]">
                                        <td class="py-2 pr-3">{{ $payment->created_at->timezone('Asia/Jakarta')->format('d M H:i') }}</td>
                                        <td class="py-2 pr-3">{{ $payment->typeLabel() }}</td>
                                        <td class="py-2 pr-3">{{ $payment->methodLabel() }}</td>
                                        <td class="py-2 pr-3 text-right">{{ $money($payment->amount) }}</td>
                                        <td class="py-2">{{ $payment->statusLabel() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            @if ($canCancel)
                <section class="surface rounded-2xl p-5 lg:p-6">
                    <h2 class="text-lg font-medium">Batalkan booking</h2>
                    <p class="mt-2 text-sm text-[#5A6475]">
                        Bisa dibatalkan sampai {{ $cancelDeadline->timezone('Asia/Jakarta')->format('d M Y · H:i') }} WIB (2 jam sebelum berangkat).
                        @if ($quote['paid'] > 0)
                            Sudah dibayar {{ $money($quote['paid']) }}; potongan {{ round(config('javatekno.cancel_penalty') * 100) }}% dari total
                            ({{ $money($quote['penalty']) }}), refund {{ $money($quote['refund']) }}.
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
                <span class="rounded-full px-3 py-1 text-xs font-medium {{ $badge }}">{{ $booking->statusLabel() }}</span>
            </div>
            <div class="border-b border-[#e4e5dc] py-4">
                <p class="text-sm text-[#5A6475]">Perjalanan</p>
                <p class="mt-1 font-semibold">{{ $booking->schedule->route->name }}</p>
                <p class="mt-1 text-sm">{{ $booking->schedule->departure_at->timezone('Asia/Jakarta')->format('d M Y · H:i') }} WIB</p>
                @if ($booking->pickupPoint?->latitude)
                    <a class="mt-2 inline-block text-sm underline" target="_blank" rel="noopener" href="https://www.google.com/maps?q={{ $booking->pickupPoint->latitude }},{{ $booking->pickupPoint->longitude }}">Lihat titik jemput: {{ $booking->pickupPoint->name }}</a>
                @endif
                @if ($booking->dropoff_address)
                    <p class="mt-2 text-sm text-[#5A6475]">Tujuan: {{ $booking->dropoff_address }}</p>
                @endif
            </div>
            <div class="border-b border-[#e4e5dc] py-4">
                <p class="text-sm text-[#5A6475]">Kendaraan</p>
                <a href="{{ route('vehicle.show', $booking->vehicle) }}" class="mt-1 block font-semibold underline-offset-2 hover:underline">{{ $booking->vehicle->name }}</a>
                @if ($seatCodes->isNotEmpty())<p class="mt-1 text-sm">Kursi: {{ $seatCodes->join(', ') }}</p>@endif
            </div>
            <div class="border-b border-[#e4e5dc] py-4 text-sm">
                <p class="text-[#5A6475]">Penumpang</p>
                <p class="mt-1 font-semibold">{{ $booking->customer->name }}</p>
                <p class="text-[#5A6475]">{{ $booking->customer->whatsapp_number }}</p>
            </div>
            <dl class="space-y-1.5 pt-4 text-sm">
                @if ($seatCodes->isNotEmpty())
                    <div class="flex justify-between"><dt class="text-[#5A6475]">{{ $seatCount }} kursi × {{ $money($unitPrice) }}</dt><dd>{{ $money($booking->total_amount) }}</dd></div>
                @endif
                <div class="flex items-end justify-between gap-4 pt-2">
                    <dt class="font-medium text-[#5A6475]">Total</dt>
                    <dd class="text-2xl font-semibold text-[#1257E3]">{{ $money($booking->total_amount) }}</dd>
                </div>
                @if ($paid > 0)
                    <div class="flex justify-between"><dt class="text-[#5A6475]">Terbayar</dt><dd>{{ $money($paid) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-[#5A6475]">Sisa</dt><dd>{{ $money(max(0, $booking->total_amount - $paid)) }}</dd></div>
                @endif
            </dl>
            @if ($booking->booking_code)
                <div class="mt-4 flex flex-wrap gap-3 border-t border-[#e4e5dc] pt-4 text-sm">
                    <a href="{{ route('booking.invoice', $booking) }}" class="underline">Invoice</a>
                    @if ($ticket && $status === 'confirmed')<a href="{{ route('booking.ticket', $booking) }}" class="underline">Tiket digital</a>@endif
                </div>
            @endif
        </aside>
    </div>
</section>
@endsection
