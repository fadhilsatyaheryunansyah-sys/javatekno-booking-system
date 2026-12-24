@extends('layouts.admin')
@section('title', 'Jadwal')
@section('content')
<div class="mb-7 flex items-end justify-between gap-4"><div><p class="text-sm font-bold text-[#66736f]">Operasi keberangkatan</p><h1 class="page-heading mt-2">Jadwal</h1></div><a href="{{ route('admin.schedules.create') }}" class="primary-button">Tambah jadwal</a></div>
<div class="surface overflow-hidden rounded-xl">
@foreach($schedules as $schedule)
<article class="data-row"><div><p class="font-black">{{ $schedule->route->name }}</p><p class="mt-1 text-sm text-[#66736f]">{{ $schedule->departure_at->timezone('Asia/Jakarta')->format('d M Y · H:i') }} WIB · {{ $schedule->vehicles->count() }} kendaraan</p></div><div class="flex items-center gap-3"><span class="text-xs font-black uppercase text-[#66736f]">{{ $schedule->status }}</span><a href="{{ route('admin.schedules.edit',$schedule) }}" class="secondary-button px-3 py-2">Edit</a><form method="post" action="{{ route('admin.schedules.destroy',$schedule) }}">@csrf @method('DELETE')<button class="secondary-button px-3 py-2 text-[#783620]">Hapus</button></form></div></article>
@endforeach
@if($schedules->isEmpty())<div class="px-5 py-12 text-center text-sm text-[#66736f]">Belum ada jadwal.</div>@endif
</div><div class="mt-5">{{ $schedules->links() }}</div>
@endsection
