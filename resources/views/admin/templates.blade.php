@extends('layouts.admin')
@section('title', 'Template WhatsApp')
@section('content')
<h1 class="page-heading mb-3">Template WhatsApp</h1>
<p class="mb-5 text-sm">Tulis <code>{pesan}</code> di tempat isi otomatis (kode OTP, kode booking, nominal). Kosongkan untuk memakai pesan bawaan.</p>
@if ($errors->any())<p class="mb-3 text-sm text-red-700">{{ $errors->first() }}</p>@endif
<form method="post" action="{{ route('admin.templates.save') }}" class="surface space-y-4 rounded-xl p-5">
    @csrf
    @foreach (\App\Models\MessageTemplate::TYPES as $type => $label)
        <label class="block text-sm font-bold">{{ $label }}<textarea name="templates[{{ $type }}]" rows="3" class="admin-field" placeholder="Halo, {pesan} Terima kasih.">{{ old('templates.'.$type, $saved[$type] ?? '') }}</textarea></label>
    @endforeach
    <button class="primary-button">Simpan template</button>
</form>
@endsection
