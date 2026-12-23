@extends('layouts.admin')
@section('title', 'Refund')
@section('content')
<h1 class="mb-5 text-2xl font-bold">Refund</h1>
@foreach ($refunds as $refund)
<article class="mb-3 rounded-xl bg-white p-4 shadow">
    <strong>{{ $refund->booking->booking_code }}</strong>
    · Rp{{ number_format($refund->amount, 0, ',', '.') }}
    · {{ $refund->status }}
    · {{ $refund->reason }}
</article>
@endforeach
{{ $refunds->links() }}
@endsection
