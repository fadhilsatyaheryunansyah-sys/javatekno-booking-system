@extends('layouts.admin')
@section('title', 'Riwayat Pemindaian')
@section('content')
<h1 class="page-heading mb-6">Riwayat Pemindaian</h1>
<form method="get" class="surface mb-5 grid gap-3 rounded-xl p-4 sm:grid-cols-4 sm:items-end">
    <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Kode booking / nama" class="admin-field">
    <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="admin-field">
    <select name="result" class="admin-field">
        <option value="">Semua hasil</option>
        @foreach (['valid' => 'Valid', 'invalid' => 'Tidak valid', 'checked_in' => 'Check-in'] as $value => $label)
            <option value="{{ $value }}" @selected(($filters['result'] ?? '') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="primary-button">Filter</button>
</form>
<div class="surface overflow-x-auto rounded-xl">
    <table class="w-full text-left text-sm">
        <thead><tr>@foreach (['Waktu', 'Booking', 'Pelanggan', 'Hasil', 'Keterangan', 'Admin'] as $head)<th class="p-3">{{ $head }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($scans as $scan)
                <tr class="border-t border-[#E7EAF0]">
                    <td class="p-3">{{ $scan->created_at->format('d/m/Y H:i') }}</td>
                    <td class="p-3">{{ $scan->ticket?->booking?->booking_code ?? '-' }}</td>
                    <td class="p-3">{{ $scan->ticket?->booking?->customer?->name ?? '-' }}</td>
                    <td class="p-3">{{ ['valid' => 'Valid', 'invalid' => 'Tidak valid', 'checked_in' => 'Check-in'][$scan->result] }}</td>
                    <td class="p-3">{{ $scan->message }}</td>
                    <td class="p-3">{{ $scan->user?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-6 text-center">Belum ada pemindaian.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $scans->links() }}</div>
@endsection
