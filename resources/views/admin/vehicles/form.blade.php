@extends('layouts.admin')
@section('title', $vehicle ? 'Edit Kendaraan' : 'Tambah Kendaraan')
@section('content')
<div class="mb-7"><p class="text-sm font-bold text-[#66736f]">Master kendaraan</p><h1 class="page-heading mt-2">{{ $vehicle ? 'Edit kendaraan' : 'Tambah kendaraan' }}</h1></div>
<form method="post" action="{{ $vehicle ? route('admin.vehicles.update', $vehicle) : route('admin.vehicles.store') }}" class="surface max-w-4xl rounded-xl p-6">
    @csrf @if ($vehicle) @method('PUT') @endif
    <div class="grid gap-4 md:grid-cols-2">
        <label class="text-sm font-bold">Nama kendaraan<input name="name" value="{{ old('name', $vehicle?->name) }}" required class="admin-field"></label>
        <label class="text-sm font-bold">Nomor registrasi<input name="registration_number" value="{{ old('registration_number', $vehicle?->registration_number) }}" required class="admin-field"></label>
        <label class="text-sm font-bold">Jenis kendaraan<select name="vehicle_type_id" required class="admin-field">@foreach($vehicleTypes as $type)<option value="{{ $type->id }}" @selected(old('vehicle_type_id', $vehicle?->vehicle_type_id) == $type->id)>{{ $type->name }}</option>@endforeach</select></label>
        <label class="text-sm font-bold">Layout kursi<select name="seat_layout_template_id" class="admin-field"><option value="">Belum dipilih</option>@foreach($layouts as $layout)<option value="{{ $layout->id }}" @selected(old('seat_layout_template_id', $vehicle?->seat_layout_template_id) == $layout->id)>{{ $layout->name }}</option>@endforeach</select></label>
        <label class="text-sm font-bold">Kapasitas<input type="number" name="capacity" value="{{ old('capacity', $vehicle?->capacity) }}" required min="1" class="admin-field"></label>
        <label class="text-sm font-bold">Status<select name="status" required class="admin-field">@foreach(['available'=>'Tersedia','maintenance'=>'Perawatan','inactive'=>'Tidak aktif'] as $value=>$label)<option value="{{ $value }}" @selected(old('status', $vehicle?->status ?? 'available') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label class="text-sm font-bold md:col-span-2">Deskripsi<textarea name="description" rows="3" class="admin-field">{{ old('description', $vehicle?->description) }}</textarea></label>
    </div>
    <div class="mt-6 flex gap-3"><button class="primary-button">{{ $vehicle ? 'Simpan perubahan' : 'Tambah kendaraan' }}</button><a href="{{ route('admin.vehicles.index') }}" class="secondary-button">Batal</a></div>
</form>
@endsection
