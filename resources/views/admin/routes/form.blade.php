@extends('layouts.admin')
@section('title', $route ? 'Edit Rute' : 'Tambah Rute')
@section('content')
<div class="mb-7"><p class="text-sm font-bold text-[#66736f]">Master rute</p><h1 class="page-heading mt-2">{{ $route ? 'Edit rute' : 'Tambah rute' }}</h1></div>
<form method="post" action="{{ $route ? route('admin.routes.update', $route) : route('admin.routes.store') }}" class="surface max-w-4xl rounded-xl p-6">@csrf @if ($route) @method('PUT') @endif
<div class="grid gap-4 md:grid-cols-2">
<label class="text-sm font-bold">Nama rute<input name="name" value="{{ old('name', $route?->name) }}" required class="admin-field"></label>
<label class="text-sm font-bold">Jenis layanan<select name="service_type" class="admin-field">@foreach(['travel'=>'Travel','bus'=>'Bus Reguler'] as $value=>$label)<option value="{{ $value }}" @selected(old('service_type', $route?->service_type) === $value)>{{ $label }}</option>@endforeach</select></label>
<label class="text-sm font-bold">Origin / asal<input name="origin" value="{{ old('origin', $route?->origin) }}" required class="admin-field"></label>
<label class="text-sm font-bold">Destination / tujuan<input name="destination" value="{{ old('destination', $route?->destination) }}" required class="admin-field"></label>
<label class="text-sm font-bold">Jarak (km)<input type="number" name="distance_km" value="{{ old('distance_km', $route?->distance_km) }}" min="0" class="admin-field"></label>
<label class="text-sm font-bold">Estimasi durasi (menit)<input type="number" name="estimated_duration_minutes" value="{{ old('estimated_duration_minutes', $route?->estimated_duration_minutes) }}" min="1" class="admin-field"></label>
<label class="flex items-center gap-3 text-sm font-bold md:col-span-2"><input type="checkbox" name="active" value="1" @checked(old('active', $route?->active ?? true))>Rute aktif</label>
</div><div class="mt-6 flex gap-3"><button class="primary-button">Simpan rute</button><a href="{{ route('admin.routes.index') }}" class="secondary-button">Batal</a></div></form>
@endsection
