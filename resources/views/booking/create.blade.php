<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pilih Kursi - Javatekno</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50">
<main class="mx-auto max-w-3xl px-4 py-10">
    <a href="{{ route('search') }}" class="text-blue-700">← Kembali pencarian</a>
    <h1 class="mt-4 text-3xl font-bold">Pilih Kursi</h1>
    @if ($errors->any())
        <div class="mt-4 rounded border border-red-300 bg-red-50 p-3 text-red-800">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif
    <form method="post" action="{{ route('booking.store', $schedule) }}" class="mt-6 space-y-5 rounded-xl bg-white p-5 shadow">
        @csrf
        <input type="hidden" name="vehicle_id" value="{{ $vehicle->id }}">
        <label class="block">Nama
            <input name="customer_name" value="{{ old('customer_name') }}" required class="mt-1 w-full rounded border p-2">
        </label>
        <label class="block">Nomor WhatsApp
            <input name="whatsapp_number" value="{{ old('whatsapp_number') }}" required class="mt-1 w-full rounded border p-2">
        </label>
        @if ($schedule->route->service_type === 'travel')
            <label class="block">Titik penjemputan
                <select name="pickup_point_id" class="mt-1 w-full rounded border p-2">
                    <option value="">Pilih titik</option>
                    @foreach ($schedule->route->pickupPoints as $point)
                        <option value="{{ $point->id }}">{{ $point->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <fieldset>
            <legend class="font-semibold">Kursi</legend>
            <div class="mt-3 grid grid-cols-4 gap-2">
                @foreach ($vehicle->seatLayoutTemplate?->seats ?? [] as $seat)
                    @if ($seat->active)
                        <label class="rounded border p-3 text-center">
                            <input type="checkbox" name="seat_ids[]" value="{{ $seat->id }}">
                            {{ $seat->seat_code }}
                        </label>
                    @endif
                @endforeach
            </div>
        </fieldset>
        <button class="rounded bg-blue-700 px-5 py-2 font-semibold text-white">Lanjut ke pembayaran</button>
    </form>
</main>
</body>
</html>
