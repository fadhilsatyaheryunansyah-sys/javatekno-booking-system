@extends('layouts.customer')
@section('title', 'Sewa '.$rental->code)
@section('content')
<section class="mx-auto max-w-2xl px-4 py-10">
    <div class="surface rounded-2xl p-6">
        <p class="text-sm">Bukti pemesanan sewa</p>
        <h1 class="font-mono text-3xl font-semibold">{{ $rental->code }}</h1>
        <p class="mt-1 font-semibold text-[#1257E3]">{{ $rental->statusLabel() }}</p>
        @if (session('warning'))<p class="mt-2 text-sm">{{ session('warning') }}</p>@endif
        @if ($errors->any())<p class="mt-2 text-sm text-red-700">{{ $errors->first() }}</p>@endif
        <dl class="mt-5 space-y-2 text-sm">
            @foreach (['Mobil' => $rental->vehicle->name, 'Penyewa' => $rental->name, 'Mulai' => $rental->start_at->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB', 'Selesai' => $rental->end_at->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB', 'Lama' => $rental->days.' hari', 'Pengantaran' => $rental->delivery_address ?: 'Ambil di kantor', 'Total' => 'Rp'.number_format($rental->total, 0, ',', '.')] as $label => $value)
                <div class="flex justify-between gap-4"><dt class="text-[#5A6475]">{{ $label }}</dt><dd class="text-right font-semibold">{{ $value }}</dd></div>
            @endforeach
        </dl>
        @if ($rental->admin_note)<p class="mt-3 text-sm">Catatan admin: {{ $rental->admin_note }}</p>@endif
    </div>
    @if ($rental->status === 'pending_payment' && $rental->expires_at->isFuture())
        <div class="surface mt-4 rounded-2xl p-6">
            <p class="text-sm">Bayar sebelum {{ $rental->expires_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB.</p>
            <form method="post" action="{{ route('rental.pay', $rental) }}" class="mt-3">@csrf<button class="customer-primary">Bayar lewat Midtrans</button></form>
            <form method="post" action="{{ route('rental.proof', $rental) }}" enctype="multipart/form-data" class="mt-5">@csrf
                <p class="text-sm font-semibold">Atau transfer {{ collect(config('javatekno.bank'))->filter()->join(' · ') }}</p>
                <input type="file" name="proof" required accept=".jpg,.jpeg,.png,.pdf" class="customer-field mt-2">
                <button class="customer-primary mt-2">Unggah bukti transfer</button>
            </form>
            <form method="post" action="{{ route('rental.cancel', $rental) }}" class="mt-4">@csrf<button class="text-sm underline">Batalkan sewa</button></form>
        </div>
    @endif
</section>
@endsection
