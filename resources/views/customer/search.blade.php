<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cari Jadwal - Javatekno</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <main class="mx-auto max-w-5xl px-4 py-10">
        <h1 class="text-3xl font-bold">Cari Jadwal Javatekno</h1>

        <form method="get" class="mt-6 grid gap-4 rounded-xl bg-white p-5 shadow md:grid-cols-3">
            <label>Tanggal
                <input type="date" name="date" value="{{ request('date') }}" required class="mt-1 w-full rounded border p-2">
            </label>
            <label>Rute
                <select name="route_id" required class="mt-1 w-full rounded border p-2">
                    <option value="">Pilih rute</option>
                    @foreach ($routes as $route)
                        <option value="{{ $route->id }}" @selected((string) request('route_id') === (string) $route->id)>
                            {{ $route->name }}
                        </option>
                    @endforeach
                </select>
            </label>
            <button class="mt-6 rounded bg-blue-700 px-4 py-2 font-semibold text-white">Cari jadwal</button>
        </form>

        <section class="mt-8 space-y-5">
            @forelse ($schedules as $schedule)
                @foreach ($schedule->vehicles as $vehicle)
                    @php
                        $tariff = $schedule->route->tariffs()
                            ->where('vehicle_type_id', $vehicle->vehicle_type_id)
                            ->where('valid_from', '<=', now()->toDateString())
                            ->where(fn ($query) => $query->whereNull('valid_until')->orWhere('valid_until', '>=', now()->toDateString()))
                            ->latest('valid_from')->first();
                    @endphp
                    <article class="rounded-xl bg-white p-5 shadow">
                        <h2 class="text-xl font-semibold">{{ $schedule->route->name }}</h2>
                        <p>{{ $schedule->departure_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>
                        <p>{{ $vehicle->name }} · {{ $vehicle->seatLayoutTemplate?->capacity ?? $vehicle->capacity }} kursi</p>
                        <p class="font-semibold">{{ $tariff ? 'Rp'.number_format($tariff->price_per_seat, 0, ',', '.').' / kursi' : 'Tarif belum tersedia' }}</p>
                        <a href="{{ route('booking.create', [$schedule, $vehicle]) }}" class="mt-3 inline-block rounded bg-blue-700 px-4 py-2 text-white">Pilih kendaraan</a>
                    </article>
                @endforeach
            @empty
                <p class="text-slate-600">Belum ada jadwal untuk pencarian ini.</p>
            @endforelse
        </section>
    </main>
</body>
</html>
