@extends('layouts.admin')
@section('title', 'Check-in')
@section('content')
<h1 class="mb-5 text-2xl font-bold">Check-in</h1>
<form method="post" action="{{ route('admin.check-in.verify') }}" class="max-w-xl rounded-xl bg-white p-5 shadow">
    @csrf
    <label class="block">QR Token<input name="qr_token" class="mt-1 w-full rounded border p-2"></label>
    <p class="my-3 text-center text-slate-500">atau</p>
    <label class="block">Kode Booking<input name="booking_code" placeholder="JVK-2026-1001" class="mt-1 w-full rounded border p-2"></label>
    <button class="mt-4 rounded bg-blue-700 px-5 py-2 text-white">Validasi check-in</button>
</form>
@endsection
