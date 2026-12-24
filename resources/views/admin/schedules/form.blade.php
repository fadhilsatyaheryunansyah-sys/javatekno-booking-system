@extends('layouts.admin')
@section('title', $schedule ? 'Edit Jadwal' : 'Tambah Jadwal')
@section('content')
<div class="mb-7"><p class="text-sm font-bold text-[#66736f]">Master jadwal</p><h1 class="page-heading mt-2">{{ $schedule ? 'Edit jadwal' : 'Tambah jadwal' }}</h1></div>
<form method="post" action="{{ $schedule ? route('admin.schedules.update',$schedule) : route('admin.schedules.store') }}" class="surface max-w-5xl rounded-xl p-6">@csrf @if($schedule) @method('PUT') @endif
<div class="grid gap-4 md:grid-cols-2">
<label class="text-sm font-bold">Rute<select name="route_id" required class="admin-field">@foreach($routes as $route)<option value="{{ $route->id }}" @selected(old('route_id',$schedule?->route_id)==$route->id)>{{ $route->name }}</option>@endforeach</select></label>
<label class="text-sm font-bold">Waktu keberangkatan<input type="datetime-local" name="departure_at" value="{{ old('departure_at',$schedule?->departure_at?->timezone('Asia/Jakarta')->format('Y-m-d\\TH:i')) }}" required class="admin-field"></label>
<label class="text-sm font-bold">Estimasi kedatangan (opsional)<input type="datetime-local" name="arrival_estimate_at" value="{{ old('arrival_estimate_at',$schedule?->arrival_estimate_at?->timezone('Asia/Jakarta')->format('Y-m-d\\TH:i')) }}" class="admin-field"></label>
<label class="text-sm font-bold">Durasi perjalanan (menit)<input type="number" name="estimated_duration_minutes" value="{{ old('estimated_duration_minutes',$schedule?->estimated_duration_minutes) }}" required min="1" class="admin-field"></label>
<label class="text-sm font-bold">Status<select name="status" class="admin-field">@foreach(['scheduled','boarding','departed','delayed','completed','cancelled'] as $status)<option value="{{ $status }}" @selected(old('status',$schedule?->status ?? 'scheduled')==$status)>{{ $status }}</option>@endforeach</select></label>
</div>
<fieldset class="mt-6"><legend class="text-sm font-black">Kendaraan eligible</legend><div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">@foreach($vehicles as $vehicle)<label class="flex items-center gap-3 rounded-lg border border-[#dedfd7] px-3 py-3 text-sm"><input type="checkbox" name="vehicle_ids[]" value="{{ $vehicle->id }}" @checked(in_array($vehicle->id, old('vehicle_ids',$schedule?->vehicles->pluck('id')->all() ?? [])))><span><strong>{{ $vehicle->name }}</strong><span class="block text-xs text-[#66736f]">{{ $vehicle->registration_number }}</span></span></label>@endforeach</div></fieldset>
<div class="mt-6 flex gap-3"><button class="primary-button">Simpan jadwal</button><a href="{{ route('admin.schedules.index') }}" class="secondary-button">Batal</a></div>
</form>
@endsection
