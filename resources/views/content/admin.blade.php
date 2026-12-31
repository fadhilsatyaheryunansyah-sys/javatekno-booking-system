@extends('layouts.admin')
@section('title', 'Promo & Artikel')
@section('content')
<h1 class="page-heading mb-6">Promo & Artikel</h1>
@if ($errors->any())<p class="mb-4 text-sm text-red-700">{{ $errors->first() }}</p>@endif
<form method="post" enctype="multipart/form-data" action="{{ $editing ? route('admin.posts.update', $editing) : route('admin.posts.store') }}" class="surface grid gap-3 rounded-xl p-5 md:grid-cols-2">
    @csrf
    <label class="text-sm font-bold">Jenis<select name="type" class="admin-field"><option value="promo">Promo</option><option value="article" @selected(old('type', $editing?->type) === 'article')>Artikel</option></select></label>
    <label class="text-sm font-bold">Judul<input name="title" required class="admin-field" value="{{ old('title', $editing?->title) }}"></label>
    <label class="text-sm font-bold md:col-span-2">Isi<textarea name="body" rows="4" required class="admin-field">{{ old('body', $editing?->body) }}</textarea></label>
    <label class="text-sm font-bold md:col-span-2">Ketentuan (opsional)<textarea name="terms" rows="2" class="admin-field">{{ old('terms', $editing?->terms) }}</textarea></label>
    <label class="text-sm font-bold">Mulai<input type="date" name="starts_at" class="admin-field" value="{{ old('starts_at', $editing?->starts_at?->toDateString()) }}"></label>
    <label class="text-sm font-bold">Berakhir<input type="date" name="ends_at" class="admin-field" value="{{ old('ends_at', $editing?->ends_at?->toDateString()) }}"></label>
    <label class="text-sm font-bold">Gambar banner<input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="admin-field"></label>
    <label class="text-sm font-bold"><input type="checkbox" name="active" value="1" @checked(! $editing || $editing->active)> Aktif</label>
    <button class="primary-button">{{ $editing ? 'Simpan perubahan' : 'Tambah konten' }}</button>
</form>
@foreach ($posts as $post)
    <div class="surface mt-3 flex flex-wrap items-center justify-between gap-3 rounded-xl p-4">
        <p><strong>{{ $post->title }}</strong> · {{ $post->type === 'promo' ? 'Promo' : 'Artikel' }}{{ $post->active ? '' : ' · nonaktif' }}</p>
        <div class="flex gap-3">
            <a href="{{ route('admin.posts.index', ['edit' => $post->id]) }}" class="underline">Edit</a>
            <form method="post" action="{{ route('admin.posts.destroy', $post) }}">@csrf @method('DELETE')<button class="underline">Hapus</button></form>
        </div>
    </div>
@endforeach
@endsection
