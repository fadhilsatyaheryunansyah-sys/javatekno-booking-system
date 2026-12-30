@extends('layouts.customer')
@section('title', 'Cek booking - Javatekno')
@section('content')
<section class="mx-auto max-w-xl px-4 py-10 lg:py-16">
    <h1 class="text-3xl font-medium tracking-tight">Cek booking</h1>
    <p class="mt-2 text-sm text-[#5A6475]">Masukkan kode booking dan nomor WhatsApp yang dipakai saat memesan untuk melunasi atau membatalkan booking.</p>
    <form method="post" action="{{ route('booking.lookup.find') }}" class="surface mt-6 grid gap-4 rounded-2xl p-5 lg:p-6">
        @csrf
        <label class="text-sm font-medium">Kode booking
            <input name="booking_code" value="{{ old('booking_code') }}" required class="customer-field mt-2 font-mono" placeholder="JVK-2026-1001">
        </label>
        <label class="text-sm font-medium">Nomor WhatsApp
            <input name="whatsapp_number" value="{{ old('whatsapp_number') }}" required class="customer-field mt-2" placeholder="08xxxxxxxxxx">
        </label>
        <button type="submit" class="customer-primary">Buka booking</button>
    </form>
</section>
@endsection
