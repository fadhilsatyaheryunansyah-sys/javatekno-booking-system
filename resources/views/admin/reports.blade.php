@extends('layouts.admin')
@section('title', 'Laporan')
@section('content')
<div class="mb-7">
    <p class="text-sm font-bold text-[#66736f]">Ekspor data operasional</p>
    <h1 class="page-heading mt-2">Laporan</h1>
</div>
<form method="get" action="{{ route('admin.reports.export') }}" class="surface grid max-w-4xl gap-4 rounded-xl p-6 md:grid-cols-4">
    <label class="text-sm font-bold">Jenis laporan
        <select name="type" class="admin-field"><option value="booking">Booking</option><option value="payment">Pembayaran</option><option value="departure">Keberangkatan</option><option value="refund">Refund</option><option value="rental">Rental mobil</option></select>
    </label>
    <label class="text-sm font-bold">Dari
        <input type="date" name="from" required class="admin-field">
    </label>
    <label class="text-sm font-bold">Sampai
        <input type="date" name="to" required class="admin-field">
    </label>
    <div class="flex items-end"><button class="primary-button w-full">Unduh XLSX</button></div>
</form>
@endsection
