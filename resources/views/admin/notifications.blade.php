@extends('layouts.admin')
@section('title', 'Notifikasi')
@section('content')
<div class="mb-7">
    <p class="text-sm text-[#5A6475]">Pesan WhatsApp dan status provider</p>
    <h1 class="page-heading mt-2">Notifikasi</h1>
</div>
<div class="surface overflow-hidden rounded-[20px]">
    @forelse ($notifications as $notification)
        <article class="data-row">
            <div class="min-w-0">
                <p class="font-medium">{{ $notification->type }}</p>
                <p class="mt-1 truncate text-sm text-[#5A6475]">{{ $notification->destination }}</p>
                @if ($notification->failure)
                    <p class="mt-1 max-w-xl text-sm text-[#C5221F]">{{ $notification->failure }}</p>
                @endif
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs font-medium text-[#5A6475]">{{ $notification->status }}</span>
                @if ($notification->status !== 'sent')
                    <form method="post" action="{{ route('admin.notifications.retry', $notification) }}">
                        @csrf
                        <button type="submit" class="secondary-button px-3 py-2">Kirim ulang</button>
                    </form>
                @endif
            </div>
        </article>
    @empty
        <div class="px-5 py-12 text-center text-sm text-[#5A6475]">Belum ada riwayat notifikasi.</div>
    @endforelse
</div>
<div class="mt-5">{{ $notifications->links() }}</div>
@endsection
