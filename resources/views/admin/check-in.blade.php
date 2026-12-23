@extends('layouts.admin')
@section('title', 'Check-in')
@section('content')
<div class="mb-7">
    <p class="text-sm font-bold text-[#66736f]">Pintu keberangkatan</p>
    <h1 class="page-heading mt-2">Check-in</h1>
</div>
<form method="post" action="{{ route('admin.check-in.verify') }}" class="surface max-w-2xl rounded-xl p-6">
    @csrf
    <div class="grid gap-5 sm:grid-cols-[minmax(0,1fr)_56px_minmax(0,1fr)] sm:items-end">
        <label class="block text-sm font-bold">QR ticket
            <input name="qr_token" class="admin-field font-mono" placeholder="Tempel token hasil pemindaian">
        </label>
        <div class="hidden pb-3 text-center text-xs font-black uppercase text-[#8a948f] sm:block">atau</div>
        <label class="block text-sm font-bold">Kode booking
            <input name="booking_code" placeholder="JVK-2026-1001" class="admin-field uppercase">
        </label>
    </div>
    <button class="primary-button mt-6">Validasi check-in</button>
</form>
@endsection
