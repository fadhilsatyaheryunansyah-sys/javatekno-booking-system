@extends('layouts.admin')
@section('title', 'Laporan')
@section('content')
<h1 class="mb-5 text-2xl font-bold">Ekspor laporan Excel</h1>
<form method="get" action="{{ route('admin.reports.export') }}" class="grid max-w-3xl gap-3 rounded-xl bg-white p-5 shadow md:grid-cols-4">
    <select name="type" class="rounded border p-2"><option value="booking">Booking</option><option value="payment">Pembayaran</option><option value="departure">Keberangkatan</option><option value="refund">Refund</option></select>
    <input type="date" name="from" required class="rounded border p-2">
    <input type="date" name="to" required class="rounded border p-2">
    <button class="rounded bg-blue-700 px-4 py-2 text-white">Unduh XLSX</button>
</form>
@endsection
