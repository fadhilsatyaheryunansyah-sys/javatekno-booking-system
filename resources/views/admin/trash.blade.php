@extends('layouts.admin')
@section('title', 'Trash')
@section('content')
<div class="mb-7">
    <p class="text-sm font-bold text-[#66736f]">Retensi 30 hari</p>
    <h1 class="page-heading mt-2">Trash operasional</h1>
</div>
<div class="grid gap-4 md:grid-cols-2">
    @foreach ([['Kendaraan', $vehicles], ['Rute', $routes], ['Jadwal', $schedules], ['Booking', $bookings]] as [$label, $items])
        <section class="surface rounded-xl">
            <header class="surface-header"><h2 class="font-black">{{ $label }}</h2><span class="text-xs font-bold text-[#66736f]">{{ count($items) }} item</span></header>
            @forelse ($items as $item)<p class="data-row">{{ $item->name ?? $item->booking_code ?? '#'.$item->id }}</p>@empty<p class="px-5 py-8 text-sm text-[#66736f]">Kosong</p>@endforelse
        </section>
    @endforeach
</div>
@endsection
