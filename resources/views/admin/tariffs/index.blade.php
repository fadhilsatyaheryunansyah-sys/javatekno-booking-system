@extends('layouts.admin')
@section('title', 'Tarif')
@section('content')
<div class="mb-7 flex items-end justify-between gap-4"><div><p class="text-sm font-bold text-[#66736f]">Harga per kursi</p><h1 class="page-heading mt-2">Tarif</h1></div><a href="{{ route('admin.tariffs.create') }}" class="primary-button">Tambah tarif</a></div>
<div class="surface overflow-hidden rounded-xl">
@foreach ($tariffs as $tariff)
<article class="data-row"><div><p class="font-black">{{ $tariff->route->name }}</p><p class="mt-1 text-sm text-[#66736f]">{{ $tariff->vehicleType->name }} · Berlaku {{ $tariff->valid_from->format('d M Y') }}{{ $tariff->valid_until ? ' s.d. '.$tariff->valid_until->format('d M Y') : '' }}</p></div><div class="flex items-center gap-3"><strong>Rp{{ number_format($tariff->price_per_seat,0,',','.') }}</strong><a href="{{ route('admin.tariffs.edit',$tariff) }}" class="secondary-button px-3 py-2">Edit</a><form method="post" action="{{ route('admin.tariffs.destroy',$tariff) }}">@csrf @method('DELETE')<button class="secondary-button px-3 py-2 text-[#783620]">Hapus</button></form></div></article>
@endforeach
@if ($tariffs->isEmpty())<div class="px-5 py-12 text-center text-sm text-[#66736f]">Belum ada tarif.</div>@endif
</div><div class="mt-5">{{ $tariffs->links() }}</div>
@endsection
