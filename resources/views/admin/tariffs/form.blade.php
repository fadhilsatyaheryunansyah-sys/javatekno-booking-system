@extends('layouts.admin')
@section('title', $tariff ? 'Edit Tarif' : 'Tambah Tarif')
@section('content')
<div class="mb-7"><p class="text-sm font-bold text-[#66736f]">Master tarif</p><h1 class="page-heading mt-2">{{ $tariff ? 'Edit tarif' : 'Tambah tarif' }}</h1></div>
<form method="post" action="{{ $tariff ? route('admin.tariffs.update',$tariff) : route('admin.tariffs.store') }}" class="surface max-w-4xl rounded-xl p-6">@csrf @if($tariff) @method('PUT') @endif
<div class="grid gap-4 md:grid-cols-2">
<label class="text-sm font-bold">Rute<select name="route_id" required class="admin-field">@foreach($routes as $route)<option value="{{ $route->id }}" @selected(old('route_id',$tariff?->route_id)==$route->id)>{{ $route->name }}</option>@endforeach</select></label>
<label class="text-sm font-bold">Jenis kendaraan<select name="vehicle_type_id" required class="admin-field">@foreach($vehicleTypes as $type)<option value="{{ $type->id }}" @selected(old('vehicle_type_id',$tariff?->vehicle_type_id)==$type->id)>{{ $type->name }}</option>@endforeach</select></label>
<label class="text-sm font-bold">Harga per kursi<input type="number" name="price_per_seat" value="{{ old('price_per_seat',$tariff?->price_per_seat) }}" required min="1" class="admin-field"></label>
<label class="text-sm font-bold">Mulai berlaku<input type="date" name="valid_from" value="{{ old('valid_from',$tariff?->valid_from?->toDateString() ?? now()->toDateString()) }}" required class="admin-field"></label>
<label class="text-sm font-bold md:col-span-2">Berlaku sampai (opsional)<input type="date" name="valid_until" value="{{ old('valid_until',$tariff?->valid_until?->toDateString()) }}" class="admin-field"></label>
</div><div class="mt-6 flex gap-3"><button class="primary-button">Simpan tarif</button><a href="{{ route('admin.tariffs.index') }}" class="secondary-button">Batal</a></div></form>
@endsection
