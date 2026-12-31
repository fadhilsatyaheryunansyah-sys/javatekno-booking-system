<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Javatekno')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="customer-shell">
    <header class="customer-nav sticky top-0 z-40">
        <div class="mx-auto flex h-[72px] max-w-7xl items-center justify-between px-4 lg:px-8">
            <a href="{{ route('home') }}" class="customer-wordmark" aria-label="Javatekno, ke beranda">
                <span class="brand-ring" aria-hidden="true"></span>
                <span>
                    <span class="block text-[15px] font-semibold tracking-wide text-[#0B1220]">JAVATEKNO</span>
                    <span class="block text-xs text-[#5A6475]">Car &amp; Bus Booking</span>
                </span>
            </a>
            @php($links = ['Beranda' => route('home'), 'Armada' => route('catalog'), 'Promo' => route('promo'), 'Info' => route('info'), 'Cek booking' => route('booking.lookup'), auth()->check() ? 'Dashboard admin' : 'Akses admin' => auth()->check() ? route('admin.dashboard') : route('login')])
            <nav class="hidden items-center gap-5 lg:flex" aria-label="Navigasi utama">
                @foreach ($links as $label => $url)<a href="{{ $url }}" class="text-sm text-[#5A6475]">{{ $label }}</a>@endforeach
            </nav>
            <details class="relative lg:hidden">
                <summary class="cursor-pointer text-sm font-medium">Menu</summary>
                <nav class="surface absolute right-0 mt-3 w-48 rounded-xl p-3">@foreach ($links as $label => $url)<a href="{{ $url }}" class="block py-2 text-sm">{{ $label }}</a>@endforeach</nav>
            </details>
        </div>
    </header>

    @hasSection('progress')
        <div class="border-b border-[#dedfd7] bg-[#fcfbf7]">
            <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-3 lg:px-8">
                @yield('progress')
            </div>
        </div>
    @endif

    <main>
        @if (session('status'))
            <div class="mx-auto max-w-7xl px-4 pt-5 lg:px-8">
                <div class="rounded-lg border border-[#acd1c0] bg-[#edf7f1] px-4 py-3 text-sm font-bold text-[#285c49]">{{ session('status') }}</div>
            </div>
        @endif
        @if ($errors->any())
            <div class="mx-auto max-w-7xl px-4 pt-5 lg:px-8">
                <div class="rounded-lg border border-[#e5baa9] bg-[#fff3ed] px-4 py-3 text-sm text-[#783620]">
                    @foreach ($errors->all() as $error)<p class="font-bold">{{ $error }}</p>@endforeach
                </div>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
