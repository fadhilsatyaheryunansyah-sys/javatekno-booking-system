@extends('layouts.admin')
@section('title', 'Titik Jemput')
@section('content')
<h1 class="page-heading mb-6">Titik Jemput</h1>
@if ($errors->any())<p class="mb-3 text-sm text-red-700">{{ $errors->first() }}</p>@endif
<form method="post" action="{{ $editing ? route('admin.pickups.update', $editing) : route('admin.pickups.store') }}" class="surface mb-5 grid gap-3 rounded-xl p-5 md:grid-cols-3">
    @csrf
    <label class="text-sm font-bold">Rute<select name="route_id" class="admin-field">@foreach ($routes as $route)<option value="{{ $route->id }}" @selected(old('route_id', $editing?->route_id) == $route->id)>{{ $route->name }}</option>@endforeach</select></label>
    @foreach (['name' => 'Nama titik', 'address' => 'Alamat', 'latitude' => 'Latitude', 'longitude' => 'Longitude'] as $field => $label)
        <label class="text-sm font-bold">{{ $label }}<input name="{{ $field }}" value="{{ old($field, $editing?->$field) }}" class="admin-field" @required($field !== 'address')></label>
    @endforeach
    <label class="text-sm font-bold"><input type="checkbox" name="active" value="1" @checked(! $editing || $editing->active)> Aktif</label>
    <button class="primary-button">{{ $editing ? 'Simpan' : 'Tambah' }}</button>
</form>
@foreach ($points as $point)
    <div class="surface mb-2 flex flex-wrap justify-between gap-3 rounded-xl p-4 text-sm">
        <p><strong>{{ $point->name }}</strong> · {{ $point->route?->name ?? '-' }}{{ $point->active ? '' : ' · nonaktif' }}</p>
        <div class="flex gap-3"><a class="underline" href="{{ route('admin.pickups.index', ['edit' => $point->id]) }}">Edit</a>
            <form method="post" action="{{ route('admin.pickups.destroy', $point) }}">@csrf @method('DELETE')<button class="underline">Hapus</button></form></div>
    </div>
@endforeach
@endsection
