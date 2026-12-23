<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - Javatekno Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
<nav class="bg-slate-900 px-4 py-3 text-white">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-5">
        <a href="{{ route('admin.dashboard') }}" class="font-bold">Javatekno Admin</a>
        <a href="{{ route('admin.trips.index') }}">Perjalanan</a>
        <a href="{{ route('admin.check-in.index') }}">Check-in</a>
        <a href="{{ route('admin.refunds.index') }}">Refund</a>
        <a href="{{ route('admin.reports.index') }}">Laporan</a>
        <a href="{{ route('admin.backups.index') }}">Backup</a>
        <a href="{{ route('admin.trash.index') }}">Trash</a>
    </div>
</nav>
<main class="mx-auto max-w-6xl px-4 py-8">
    @if (session('status'))<div class="mb-5 rounded border border-green-300 bg-green-50 p-3">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="mb-5 rounded border border-red-300 bg-red-50 p-3">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    @yield('content')
</main>
</body>
</html>
