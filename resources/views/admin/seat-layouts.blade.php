@extends('layouts.admin')
@section('title', 'Denah Kursi')
@section('content')
<h1 class="page-heading mb-6">Denah Kursi</h1>
@if ($errors->any())<p class="mb-4 text-sm text-red-700">{{ $errors->first() }}</p>@endif
<form method="post" action="{{ route('admin.seat-layouts.store') }}" class="surface mb-6 grid gap-3 rounded-xl p-5 md:grid-cols-5 md:items-end">
    @csrf
    <label class="text-sm font-bold">Nama<input name="name" required class="admin-field" placeholder="Bus 45 kursi 2-3"></label>
    <label class="text-sm font-bold">Susunan per baris<input name="configuration" required list="configs" class="admin-field" placeholder="2-2"></label>
    <datalist id="configs">@foreach (['1-1', '2-1', '2-2', '2-3'] as $config)<option value="{{ $config }}">@endforeach</datalist>
    <label class="text-sm font-bold">Jumlah kursi<input type="number" name="capacity" min="1" max="60" required class="admin-field"></label>
    <label class="text-sm font-bold"><input type="checkbox" name="toilet" value="1"> Ada toilet</label>
    <button class="primary-button">Buat denah</button>
</form>
<p class="mb-3 text-sm text-[#66736f]">Klik kursi untuk menonaktifkan atau mengaktifkannya. Perubahan berlaku ke semua kendaraan yang memakai denah tersebut.</p>
@foreach ($layouts as $layout)
    <details class="surface mb-3 rounded-xl p-5">
        <summary class="cursor-pointer font-bold">{{ $layout->name }} · {{ $layout->capacity }} kursi</summary>
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach ($layout->seats->sortBy([['row', 'asc'], ['column', 'asc']]) as $seat)
                <form method="post" action="{{ route('admin.seat-layouts.toggle', $seat) }}">
                    @csrf @method('PATCH')
                    <button class="secondary-button" style="{{ $seat->active ? '' : 'opacity:.4;text-decoration:line-through' }}">{{ $seat->seat_code }}</button>
                </form>
            @endforeach
        </div>
    </details>
@endforeach
@endsection
