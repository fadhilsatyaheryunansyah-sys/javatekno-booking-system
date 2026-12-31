@extends('layouts.customer')
@section('title', 'Sewa '.$vehicle->name)
@section('content')
<section class="mx-auto max-w-2xl px-4 py-10">
    <h1 class="text-3xl font-semibold">Sewa {{ $vehicle->name }}</h1>
    <p class="mt-2">Rp{{ number_format($vehicle->rental_price_per_day, 0, ',', '.') }} per 24 jam · lepas kunci · antar gratis</p>
    @if ($errors->any())<p class="mt-4 text-sm text-red-700">{{ $errors->first() }}</p>@endif
    <form method="post" action="{{ route('rental.store', $vehicle) }}" class="surface mt-5 grid gap-4 rounded-2xl p-5">
        @csrf
        @foreach ([['start_at', 'Mulai sewa', 'datetime-local'], ['days', 'Lama sewa (hari)', 'number'], ['name', 'Nama sesuai KTP', 'text'], ['whatsapp_number', 'Nomor WhatsApp', 'tel'], ['id_number', 'Nomor KTP (16 digit)', 'text'], ['license_number', 'Nomor SIM A', 'text'], ['email', 'Email (opsional)', 'email'], ['delivery_address', 'Alamat antar (kosongkan jika ambil di kantor)', 'text']] as [$field, $label, $type])
            <label class="text-sm font-semibold">{{ $label }}<input type="{{ $type }}" name="{{ $field }}" value="{{ old($field, $field === 'days' ? 1 : '') }}" class="customer-field mt-2" @if ($field === 'days') min="1" max="30" @endif @required(! in_array($field, ['email', 'delivery_address']))></label>
        @endforeach
        <p class="font-semibold">Total: <span id="total">Rp{{ number_format($vehicle->rental_price_per_day, 0, ',', '.') }}</span></p>
        @if (config('javatekno.captcha'))
            <label class="text-sm font-semibold">{{ \App\Support\Captcha::question() }}<input name="captcha" required inputmode="numeric" autocomplete="off" class="customer-field mt-2"></label>
        @endif
        <input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px">
        <button class="customer-primary">Pesan sewa</button>
    </form>
</section>
<script>
    document.querySelector('[name=days]').addEventListener('input', function () {
        document.getElementById('total').textContent = 'Rp' + (Math.max(0, this.value) * {{ (int) $vehicle->rental_price_per_day }}).toLocaleString('id-ID');
    });
</script>
@endsection
