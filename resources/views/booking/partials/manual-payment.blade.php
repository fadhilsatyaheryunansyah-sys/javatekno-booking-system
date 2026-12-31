@php($money = fn ($n) => 'Rp'.number_format($n, 0, ',', '.'))
@if ($payment->method === 'transfer')
<section class="surface rounded-2xl p-5 lg:p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs font-medium text-[#5A6475]">{{ $payment->typeLabel() }}</p>
            <h2 class="mt-1 text-xl font-medium">Transfer bank</h2>
        </div>
        <span class="rounded-full px-3 py-1 text-xs font-medium {{ $payment->status === 'rejected' ? 'bg-[#FDE7E5] text-[#C5221F]' : ($payment->status === 'awaiting_verification' ? 'bg-[#DFF5E4] text-[#176B39]' : 'bg-[#FFF1D6] text-[#8A5A00]') }}">{{ $payment->statusLabel() }}</span>
    </div>
    <p class="mt-3 text-sm text-[#5A6475]">Transfer tepat <strong class="text-[#0B1220]">{{ $money($payment->amount) }}</strong> ke rekening berikut, lalu unggah bukti transfernya.</p>
    <dl class="mt-3 grid gap-3 rounded-xl bg-[#EEF2F8] p-4 text-sm sm:grid-cols-3">
        <div><dt class="text-[#5A6475]">Bank</dt><dd class="font-semibold">{{ $bank['name'] }}</dd></div>
        <div><dt class="text-[#5A6475]">Nomor rekening</dt><dd class="font-mono font-semibold">{{ $bank['account_number'] }}</dd></div>
        <div><dt class="text-[#5A6475]">Atas nama</dt><dd class="font-semibold">{{ $bank['account_holder'] }}</dd></div>
    </dl>
    @if ($payment->status === 'rejected')
        <p class="mt-3 rounded-lg border border-[#f0c4c0] bg-[#FDE7E5] px-4 py-3 text-sm text-[#C5221F]">Bukti ditolak: {{ $payment->rejection_reason }}. Silakan unggah bukti yang benar.</p>
    @elseif ($payment->status === 'awaiting_verification')
        <p class="mt-3 text-sm text-[#176B39]">Bukti diterima {{ $payment->proof_uploaded_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB. Admin sedang memverifikasi; Anda akan diberi tahu lewat WhatsApp.</p>
    @endif
    <form method="post" action="{{ route('booking.proof.upload', [$booking, $payment]) }}" enctype="multipart/form-data" class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
        @csrf
        <label class="text-sm font-medium">{{ $payment->proof_path ? 'Ganti bukti transfer' : 'Unggah bukti transfer' }}
            <input type="file" name="proof" required accept="image/png,image/jpeg,image/webp,application/pdf" class="customer-field mt-2">
            <span class="mt-1 block text-xs font-normal text-[#5A6475]">JPG, PNG, WEBP, atau PDF. Maksimal 4 MB.</span>
        </label>
        <button type="submit" class="customer-primary">{{ $payment->proof_path ? 'Kirim ulang' : 'Unggah bukti' }}</button>
    </form>
</section>
@else
<section class="surface rounded-2xl p-5 lg:p-6">
    <p class="text-xs font-medium text-[#5A6475]">{{ $payment->typeLabel() }}</p>
    <h2 class="mt-1 text-xl font-medium">Bayar tunai di loket</h2>
    <p class="mt-3 text-sm text-[#5A6475]">Bayar <strong class="text-[#0B1220]">{{ $money($payment->amount) }}</strong> di loket Javatekno dan sebutkan kode booking <strong class="font-mono text-[#0B1220]">{{ $booking->booking_code }}</strong>. Tiket terbit setelah admin mengonfirmasi pembayaran.</p>
</section>
@endif
