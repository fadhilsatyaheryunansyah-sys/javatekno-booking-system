@extends('layouts.admin')
@section('title', 'Kendaraan')
@section('content')
<a href="{{ route('admin.seat-layouts.index') }}" class="secondary-button mb-4 inline-flex">Kelola denah kursi</a>
<a href="{{ route('admin.posts.index') }}" class="secondary-button mb-4 inline-flex">Promo &amp; artikel</a>
<div class="mb-7 flex items-end justify-between gap-4">
    <div><p class="text-sm font-bold text-[#66736f]">Data armada</p><h1 class="page-heading mt-2">Kendaraan</h1></div>
    <a href="{{ route('admin.vehicles.create') }}" class="primary-button">Tambah kendaraan</a>
</div>
<div class="surface overflow-hidden rounded-xl">
    @foreach ($vehicles as $vehicle)
        <article class="data-row">
            <div><p class="font-black">{{ $vehicle->name }}</p><p class="mt-1 text-sm text-[#66736f]">{{ $vehicle->registration_number }} · {{ $vehicle->vehicleType->name }}</p></div>
            <div class="flex items-center gap-3">
                <span class="text-xs font-black uppercase text-[#66736f]">{{ $vehicle->status }}</span>
                <a href="{{ route('admin.vehicles.edit', $vehicle) }}" class="secondary-button px-3 py-2">Edit</a>
                <form method="post" action="{{ route('admin.vehicles.destroy', $vehicle) }}">@csrf @method('DELETE')<button class="secondary-button px-3 py-2 text-[#783620]">Hapus</button></form>
            </div>
        </article>
    @endforeach
    @if ($vehicles->isEmpty())<div class="px-5 py-12 text-center text-sm text-[#66736f]">Belum ada kendaraan.</div>@endif
</div>
<div class="mt-5">{{ $vehicles->links() }}</div>
@endsection
