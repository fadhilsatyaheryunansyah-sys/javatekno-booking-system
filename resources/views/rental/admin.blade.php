@extends('layouts.admin')
@section('title', 'Rental Mobil')
@section('content')
<h1 class="page-heading mb-5">Rental Mobil</h1>
@if ($errors->any())<p class="mb-3 text-sm text-red-700">{{ $errors->first() }}</p>@endif
<details class="surface mb-5 rounded-xl p-5">
    <summary class="cursor-pointer font-bold">Harga sewa per hari (kosongkan jika tidak disewakan)</summary>
    @foreach ($vehicles as $vehicle)
        <form method="post" action="{{ route('admin.rentals.price', $vehicle) }}" class="mt-3 flex flex-wrap items-center gap-3">@csrf
            <span class="w-64 text-sm">{{ $vehicle->name }} ({{ $vehicle->capacity }} kursi)</span>
            <input type="number" name="rental_price_per_day" value="{{ $vehicle->rental_price_per_day }}" class="admin-field" aria-label="Harga sewa {{ $vehicle->name }}">
            <button class="secondary-button">Simpan</button>
        </form>
    @endforeach
</details>
@forelse ($rentals as $rental)
    <div class="surface mb-3 rounded-xl p-5 text-sm">
        <p><strong>{{ $rental->code }}</strong> · {{ $rental->statusLabel() }} · Rp{{ number_format($rental->total, 0, ',', '.') }}</p>
        <p>{{ $rental->vehicle->name }} · {{ $rental->start_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} · {{ $rental->days }} hari</p>
        <p>{{ $rental->name }} · {{ $rental->whatsapp_number }} · KTP {{ $rental->id_number }} · SIM {{ $rental->license_number }}</p>
        <p>Antar: {{ $rental->delivery_address ?: 'ambil di kantor' }}</p>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            @if ($rental->proof_path)<a class="underline" href="{{ route('admin.rentals.proof', $rental) }}" target="_blank">Lihat bukti</a>@endif
            @foreach (['awaiting_verification' => ['verify', 'Verifikasi pembayaran'], 'confirmed' => ['start', 'Serahkan mobil'], 'ongoing' => ['finish', 'Mobil kembali']] as $status => [$action, $label])
                @if ($rental->status === $status)<form method="post" action="{{ route('admin.rentals.action', [$rental, $action]) }}">@csrf<button class="primary-button">{{ $label }}</button></form>@endif
            @endforeach
            @if (in_array($rental->status, ['pending_payment', 'awaiting_verification', 'confirmed']))
                <form method="post" action="{{ route('admin.rentals.action', [$rental, 'reject']) }}" class="flex gap-2">@csrf<input name="reason" required placeholder="Alasan penolakan" class="admin-field"><button class="secondary-button">Tolak</button></form>
            @endif
        </div>
    </div>
@empty
    <p>Belum ada pesanan sewa.</p>
@endforelse
{{ $rentals->links() }}
@endsection
