@extends('layouts.admin')
@section('title', 'Rute')
@section('content')
<a href="{{ route('admin.pickups.index') }}" class="secondary-button mb-4 inline-flex">Kelola titik jemput</a>
<div class="mb-7 flex items-end justify-between gap-4"><div><p class="text-sm font-bold text-[#66736f]">Jaringan layanan</p><h1 class="page-heading mt-2">Rute</h1></div><a href="{{ route('admin.routes.create') }}" class="primary-button">Tambah rute</a></div>
<div class="surface overflow-hidden rounded-xl">
@foreach ($routes as $route)
<article class="data-row"><div><p class="font-black">{{ $route->name }}</p><p class="mt-1 text-sm text-[#66736f]">{{ $route->origin }} → {{ $route->destination }} · {{ $route->service_type }}</p></div><div class="flex items-center gap-3"><span class="text-xs font-black uppercase text-[#66736f]">{{ $route->active ? 'Aktif' : 'Nonaktif' }}</span><a href="{{ route('admin.routes.edit', $route) }}" class="secondary-button px-3 py-2">Edit</a><form method="post" action="{{ route('admin.routes.destroy', $route) }}">@csrf @method('DELETE')<button class="secondary-button px-3 py-2 text-[#783620]">Hapus</button></form></div></article>
@endforeach
@if ($routes->isEmpty())<div class="px-5 py-12 text-center text-sm text-[#66736f]">Belum ada rute.</div>@endif
</div><div class="mt-5">{{ $routes->links() }}</div>
@endsection
