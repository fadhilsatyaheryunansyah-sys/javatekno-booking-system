@extends('layouts.admin')
@section('title', 'Perjalanan')
@section('content')
<h1 class="mb-5 text-2xl font-bold">Perjalanan</h1>
@foreach ($trips as $trip)
<article class="mb-4 rounded-xl bg-white p-5 shadow">
    <p class="font-semibold">{{ $trip->schedule->route->name }} · {{ $trip->vehicle?->name }}</p>
    <form method="post" action="{{ route('admin.trips.update', $trip->schedule) }}" class="mt-3 grid gap-3 md:grid-cols-4">
        @csrf
        <select name="status" class="rounded border p-2">
            @foreach(['scheduled','boarding','departed','delayed','completed','cancelled'] as $status)
                <option value="{{ $status }}" @selected($trip->status === $status)>{{ $status }}</option>
            @endforeach
        </select>
        <input type="datetime-local" name="estimated_departure_at" class="rounded border p-2">
        <input name="delay_reason" value="{{ $trip->delay_reason }}" placeholder="Alasan keterlambatan" class="rounded border p-2">
        <button class="rounded bg-blue-700 px-4 py-2 text-white">Simpan</button>
    </form>
</article>
@endforeach
{{ $trips->links() }}
@endsection
