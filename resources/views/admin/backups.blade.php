@extends('layouts.admin')
@section('title', 'Backup')
@section('content')
<div class="mb-7">
    <p class="text-sm font-bold text-[#66736f]">Keamanan data</p>
    <h1 class="page-heading mt-2">Backup database</h1>
</div>
<form method="post" action="{{ route('admin.backups.create') }}" class="surface flex flex-wrap items-center justify-between gap-4 rounded-xl p-5">
    @csrf
    <div><p class="font-black">Buat salinan terbaru</p><p class="mt-1 text-sm text-[#66736f]">Backup disimpan terpisah dari folder publik.</p></div>
    <button class="primary-button">Buat dan unduh</button>
</form>
<section class="surface mt-5 overflow-hidden rounded-xl">
    @foreach ($backups as $backup)
        <div class="data-row"><div><p class="font-bold">{{ $backup->file_reference }}</p><p class="mt-1 text-sm text-[#66736f]">{{ $backup->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p></div><span class="rounded-full bg-[#edf7f1] px-3 py-1 text-xs font-black text-[#285c49]">{{ $backup->status }}</span></div>
    @endforeach
    @if ($backups->isEmpty())<div class="px-5 py-12 text-center text-sm text-[#66736f]">Belum ada riwayat backup.</div>@endif
</section>
<div class="mt-5">
    {{ $backups->links() }}
</div>
@endsection
