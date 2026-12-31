@extends('layouts.admin')
@section('title', 'Data Pelanggan')
@section('content')
<h1 class="page-heading mb-6">Data Pelanggan</h1>
<form class="mb-4 flex gap-3"><input name="q" value="{{ $q }}" placeholder="Nama / WhatsApp" class="admin-field"><button class="primary-button">Cari</button></form>
<div class="surface overflow-x-auto rounded-xl"><table class="w-full text-left text-sm">
    <tr>@foreach (['Nama', 'WhatsApp', 'Jumlah pesanan', 'Total terkonfirmasi'] as $head)<th class="p-3">{{ $head }}</th>@endforeach</tr>
    @forelse ($customers as $customer)
        <tr class="border-t border-[#E7EAF0]"><td class="p-3">{{ $customer->name }}</td><td class="p-3"><a class="underline" href="{{ route('admin.bookings.index', ['q' => $customer->whatsapp_number]) }}">{{ $customer->whatsapp_number }}</a></td><td class="p-3">{{ $customer->bookings }}</td><td class="p-3">Rp{{ number_format($customer->total, 0, ',', '.') }}</td></tr>
    @empty
        <tr><td colspan="4" class="p-6">Belum ada pelanggan.</td></tr>
    @endforelse
</table></div>
<div class="mt-4">{{ $customers->links() }}</div>
@endsection
