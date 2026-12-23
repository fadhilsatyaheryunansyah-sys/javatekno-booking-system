@extends('layouts.admin')
@section('title', 'Perjalanan')
@section('content')
<div class="mb-7">
    <p class="text-sm font-bold text-[#66736f]">Operasi kendaraan</p>
    <h1 class="page-heading mt-2">Perjalanan</h1>
</div>
@foreach ($trips as $trip)
<article class="surface mb-4 rounded-xl p-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-lg font-black">{{ $trip->schedule->route->name }}</p>
            <p class="mt-1 text-sm text-[#66736f]">{{ $trip->vehicle?->name ?? 'Belum dialokasikan' }} · {{ $trip->schedule->departure_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
        </div>
        <span class="rounded-full bg-[#edf2ee] px-3 py-1 text-xs font-black uppercase text-[#285c49]">{{ $trip->status }}</span>
    </div>
    <form method="post" action="{{ route('admin.trips.update', $trip->schedule) }}" class="mt-5 grid gap-3 md:grid-cols-[180px_180px_minmax(0,1fr)_110px]">
        @csrf
        <select name="status" class="admin-field mt-0">
            @foreach(['scheduled','boarding','departed','delayed','completed','cancelled'] as $status)
                <option value="{{ $status }}" @selected($trip->status === $status)>{{ $status }}</option>
            @endforeach
        </select>
        <input type="datetime-local" name="estimated_departure_at" class="admin-field mt-0">
        <input name="delay_reason" value="{{ $trip->delay_reason }}" placeholder="Alasan keterlambatan" class="admin-field mt-0">
        <button class="primary-button">Simpan</button>
    </form>
</article>
@endforeach
@if ($trips->isEmpty())
    <section class="surface rounded-xl px-6 py-16 text-center">
        <p class="text-lg font-black">Belum ada perjalanan tercatat</p>
        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-[#66736f]">Perjalanan akan muncul setelah jadwal diproses atau dikaitkan dengan kendaraan dari modul operasional.</p>
    </section>
@endif
{{ $trips->links() }}
@endsection
