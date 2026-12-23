@extends('layouts.admin')
@section('title', 'Refund')
@section('content')
<div class="mb-7">
    <p class="text-sm font-bold text-[#66736f]">Tindak lanjut finansial</p>
    <h1 class="page-heading mt-2">Refund</h1>
</div>
<div class="surface overflow-hidden rounded-xl">
@foreach ($refunds as $refund)
<article class="data-row">
    <div>
        <strong class="font-mono text-sm">{{ $refund->booking->booking_code }}</strong>
        <p class="mt-1 text-sm text-[#66736f]">{{ $refund->reason }}</p>
    </div>
    <div class="text-right">
        <strong>Rp{{ number_format($refund->amount, 0, ',', '.') }}</strong>
        <p class="mt-1 text-xs font-black uppercase text-[#66736f]">{{ $refund->status }}</p>
    </div>
</article>
@endforeach
@if ($refunds->isEmpty())
    <div class="px-5 py-12 text-center text-sm text-[#66736f]">Tidak ada permintaan refund yang tercatat.</div>
@endif
</div>
<div class="mt-5">
{{ $refunds->links() }}
</div>
@endsection
