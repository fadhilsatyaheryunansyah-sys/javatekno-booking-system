<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Javatekno')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="customer-shell">
    <header class="customer-nav sticky top-0 z-40">
        <div class="mx-auto flex h-[72px] max-w-7xl items-center justify-between px-4 lg:px-8">
            <a href="{{ route('search') }}" class="customer-wordmark" aria-label="Javatekno, kembali ke pencarian">
                <span class="customer-mark">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M4 16.5V10a8 8 0 0 1 16 0v6.5M6 19h12M7 16h10a3 3 0 0 1 3 3v1H4v-1a3 3 0 0 1 3-3Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M8 10h8M12 6v8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                </span>
                <span>
                    <span class="block text-[15px] font-black tracking-[0.14em] text-[#173f35]">JAVATEKNO</span>
                    <span class="block text-xs font-bold text-[#66736f]">Car &amp; Bus Booking</span>
                </span>
            </a>
            <nav class="hidden items-center gap-7 md:flex" aria-label="Navigasi utama">
                <a href="{{ route('search') }}" class="text-sm font-bold text-[#173f35]">Cari perjalanan</a>
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="text-sm font-bold text-[#66736f]">Dashboard admin</a>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-bold text-[#66736f]">Akses admin</a>
                @endauth
            </nav>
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
