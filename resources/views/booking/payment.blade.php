<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pembayaran - Javatekno</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50">
<main class="mx-auto max-w-3xl px-4 py-10">
    <h1 class="text-3xl font-bold">Pembayaran Booking</h1>
    @if (session('status'))<div class="mt-4 rounded border border-green-300 bg-green-50 p-3">{{ session('status') }}</div>@endif
    @if (session('otp_code_demo'))<div class="mt-4 rounded border border-blue-300 bg-blue-50 p-3">Kode demo: <strong>{{ session('otp_code_demo') }}</strong></div>@endif
    @if ($errors->any())<div class="mt-4 rounded border border-red-300 bg-red-50 p-3">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

    <section class="mt-6 rounded-xl bg-white p-5 shadow">
        <p>Kode: <strong>{{ $booking->booking_code ?? 'Draft' }}</strong></p>
        <p>Status: <strong>{{ $booking->status }}</strong></p>
        <p>Total: <strong>Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</strong></p>
    </section>

    <div class="mt-6 grid gap-5 md:grid-cols-2">
        <section class="rounded-xl bg-white p-5 shadow">
            <h2 class="text-xl font-semibold">Verifikasi WhatsApp</h2>
            <form method="post" action="{{ route('booking.otp.request', $booking) }}" class="mt-3">
                @csrf
                <input type="hidden" name="whatsapp_number" value="{{ $booking->customer->whatsapp_number }}">
                <button class="rounded bg-slate-800 px-4 py-2 text-white">Minta OTP</button>
            </form>
            <form method="post" action="{{ route('booking.otp.verify', $booking) }}" class="mt-3">
                @csrf
                <input name="otp" inputmode="numeric" maxlength="6" required class="w-full rounded border p-2" placeholder="Kode OTP">
                <button class="mt-2 rounded bg-slate-800 px-4 py-2 text-white">Verifikasi</button>
            </form>
        </section>

        <section class="rounded-xl bg-white p-5 shadow">
            <h2 class="text-xl font-semibold">Pembayaran</h2>
            <form method="post" action="{{ route('booking.pay', $booking) }}" class="mt-3 space-y-3">
                @csrf
                <label class="block">Jenis
                    <select name="payment_type" class="mt-1 w-full rounded border p-2">
                        <option value="full">Pembayaran penuh</option>
                        <option value="dp">DP</option>
                        <option value="cash">Tunai</option>
                    </select>
                </label>
                <label class="block">Metode
                    <select name="method" class="mt-1 w-full rounded border p-2">
                        <option value="gateway">Payment gateway</option>
                        <option value="cash">Tunai</option>
                    </select>
                </label>
                <button class="rounded bg-blue-700 px-4 py-2 text-white">Proses pembayaran</button>
            </form>
        </section>
    </div>
</main>
</body>
</html>
