@extends('layouts.admin')
@section('title', 'Backup')
@section('content')
<h1 class="mb-5 text-2xl font-bold">Backup database</h1>
<form method="post" action="{{ route('admin.backups.create') }}">@csrf<button class="rounded bg-blue-700 px-5 py-2 text-white">Buat dan unduh backup</button></form>
<section class="mt-6 rounded-xl bg-white p-5 shadow">
    @foreach ($backups as $backup)<p>{{ $backup->created_at }} · {{ $backup->file_reference }} · {{ $backup->status }}</p>@endforeach
    {{ $backups->links() }}
</section>
@endsection
