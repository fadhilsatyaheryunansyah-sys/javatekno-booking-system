@extends('layouts.admin')
@section('title', 'Trash')
@section('content')
<h1 class="mb-5 text-2xl font-bold">Trash operasional</h1>
<div class="grid gap-4 md:grid-cols-2">
    @foreach ([['Kendaraan', $vehicles], ['Rute', $routes], ['Jadwal', $schedules], ['Booking', $bookings]] as [$label, $items])
        <section class="rounded-xl bg-white p-5 shadow">
            <h2 class="font-semibold">{{ $label }}</h2>
            @forelse ($items as $item)<p class="mt-2">{{ $item->name ?? $item->booking_code ?? '#'.$item->id }}</p>@empty<p class="mt-2 text-slate-500">Kosong</p>@endforelse
        </section>
    @endforeach
</div>
@endsection
