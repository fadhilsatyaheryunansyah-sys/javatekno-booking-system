<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - Javatekno Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-shell">
<div class="lg:flex lg:min-h-screen">
    <aside class="admin-sidebar fixed inset-y-0 left-0 z-40 hidden w-[248px] px-4 py-5 lg:flex lg:flex-col">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-2">
            <span class="brand-ring" aria-hidden="true"></span>
            <span>
                <span class="block text-[15px] font-black tracking-wide">JAVATEKNO</span>
                <span class="block text-xs text-[#5A6475]">Control center</span>
            </span>
        </a>

        <nav class="mt-8 min-h-0 flex-1 space-y-1 overflow-y-auto overscroll-contain pr-1" aria-label="Navigasi admin">
            <a href="{{ route('admin.dashboard') }}" class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1" stroke="currentColor" stroke-width="1.8"/><rect x="14" y="3" width="7" height="7" rx="1" stroke="currentColor" stroke-width="1.8"/><rect x="3" y="14" width="7" height="7" rx="1" stroke="currentColor" stroke-width="1.8"/><rect x="14" y="14" width="7" height="7" rx="1" stroke="currentColor" stroke-width="1.8"/></svg>
                Ringkasan
            </a>
            <a href="{{ route('admin.trips.index') }}" class="admin-nav-link {{ request()->routeIs('admin.trips.*') ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 17h14M7 17l-1 3m11-3 1 3M6 14V8a6 6 0 0 1 12 0v6H6Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Perjalanan
            </a>
            <a href="{{ route('admin.vehicles.index') }}" class="admin-nav-link {{ request()->routeIs('admin.vehicles.*') ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 17h14M7 17l-1 3m11-3 1 3M6 14V8a6 6 0 0 1 12 0v6H6Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Kendaraan
            </a>
            <a href="{{ route('admin.routes.index') }}" class="admin-nav-link {{ request()->routeIs('admin.routes.*') ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4v5h14v11M5 9l5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Rute
            </a>
            <a href="{{ route('admin.tariffs.index') }}" class="admin-nav-link {{ request()->routeIs('admin.tariffs.*') ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16v10H4V7Zm4 3h3m2 4h3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Tarif
            </a>
            <a href="{{ route('admin.schedules.index') }}" class="admin-nav-link {{ request()->routeIs('admin.schedules.*') ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M7 3v4m10-4v4M3 10h18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                Jadwal
            </a>
            <a href="{{ route('admin.check-in.index') }}" class="admin-nav-link {{ request()->routeIs('admin.check-in.*') ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 4h5v5H4V4Zm11 0h5v5h-5V4ZM4 15h5v5H4v-5Zm11 0h5v5h-5v-5ZM12 4v16M4 12h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                Validasi Tiket
            </a>
            <a href="{{ route('admin.cash-payments.index') }}" class="admin-nav-link {{ request()->routeIs('admin.cash-payments.*') ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="12" rx="2" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.8"/></svg>
                Tunai &amp; transfer
            </a>
            <a href="{{ route('admin.bookings.index') }}" class="admin-nav-link {{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                Pemesanan
            </a>
            @foreach (['rentals.index' => 'Rental Mobil', 'customers.index' => 'Data Pelanggan', 'posts.index' => 'Promo & Artikel', 'templates.index' => 'Template WhatsApp', 'pickups.index' => 'Titik Jemput'] as $target => $label)
                <a href="{{ route('admin.'.$target) }}" class="admin-nav-link {{ request()->routeIs('admin.'.\Illuminate\Support\Str::before($target, '.').'.*') ? 'active' : '' }}"><span aria-hidden="true" style="width:18px;text-align:center">•</span>{{ $label }}</a>
            @endforeach
            <a href="{{ route('admin.refunds.index') }}" class="admin-nav-link {{ request()->routeIs('admin.refunds.*') ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M7 3v4m10-4v4M5 7l1 13h12l1-13M9 11v5m6-5v5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Refund
            </a>
            <a href="{{ route('admin.reports.index') }}" class="admin-nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 20V10m5 10V4m5 16v-7m5 7V7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                Laporan
            </a>
            <a href="{{ route('admin.backups.index') }}" class="admin-nav-link {{ request()->routeIs('admin.backups.*') ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M4 20h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Backup
            </a>
            <a href="{{ route('admin.notifications.index') }}" class="admin-nav-link {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Notifikasi
            </a>
            <a href="{{ route('admin.trash.index') }}" class="admin-nav-link {{ request()->routeIs('admin.trash.*') ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M9 3h6l1 4H8l1-4Zm-2 4 1 14h8l1-14M10 11v6m4-6v6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Trash
            </a>
        </nav>

        <div class="mt-auto border-t border-[#0B1220]/10 px-2 pt-4">
            <p class="text-xs text-[#5A6475]">Sesi Super Admin</p>
            <p class="mt-1 truncate text-sm font-bold">{{ auth()->user()->name }}</p>
        </div>
    </aside>

    <div class="lg:ml-[248px] lg:min-w-0 lg:flex-1" x-data="{ mobileNav: false }" @keydown.escape.window="mobileNav = false">
        <header class="admin-topbar sticky top-0 z-30 h-16">
            <div class="flex h-full items-center justify-between px-4 lg:px-8">
                <button type="button" class="secondary-button lg:hidden" @click="mobileNav = ! mobileNav" :aria-expanded="mobileNav.toString()" aria-controls="mobile-admin-nav" aria-label="Buka navigasi">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                </button>
                <p class="hidden text-sm font-bold lg:block">{{ $adminPageLabel ?? 'Javatekno Operations' }}</p>
                <div class="ml-auto flex items-center gap-3">
                    <span class="hidden text-sm text-[#66736f] sm:block">Asia/Jakarta</span>
                    <span class="h-2 w-2 rounded-full bg-[#36a269]" title="Sistem aktif"></span>
                    <a href="{{ route('profile.edit') }}" class="grid h-9 w-9 place-items-center rounded-full bg-[#19211f] text-xs font-black text-white" aria-label="Profil">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</a>
                </div>
            </div>
        </header>

        <nav id="mobile-admin-nav" x-show="mobileNav" x-cloak class="border-b border-[#E7EAF0] bg-[#FCFCFE] px-4 py-3 lg:hidden" aria-label="Navigasi admin mobile">
            <div class="grid grid-cols-2 gap-2">
                @foreach([
                    ['admin.dashboard', 'Ringkasan'],
                    ['admin.trips.index', 'Perjalanan'],
                    ['admin.check-in.index', 'Validasi Tiket'],
                    ['admin.bookings.index', 'Pemesanan'],
                    ['admin.cash-payments.index', 'Tunai & transfer'],
                    ['admin.refunds.index', 'Refund'],
                    ['admin.reports.index', 'Laporan'],
                    ['admin.backups.index', 'Backup'],
                    ['admin.notifications.index', 'Notifikasi'],
                ] as [$route, $label])
                    <a href="{{ route($route) }}" class="rounded-lg border border-[#dedfd7] px-3 py-2 text-sm font-bold">{{ $label }}</a>
                @endforeach
            </div>
        @foreach (['rentals.index' => 'Rental Mobil', 'customers.index' => 'Data Pelanggan', 'posts.index' => 'Promo & Artikel', 'templates.index' => 'Template WhatsApp', 'pickups.index' => 'Titik Jemput'] as $target => $label)
                <a href="{{ route('admin.'.$target) }}" class="admin-nav-link {{ request()->routeIs('admin.'.\Illuminate\Support\Str::before($target, '.').'.*') ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
            </nav>

        <main class="mx-auto max-w-[1180px] px-4 py-7 lg:px-8 lg:py-8">
            @if (session('status'))
                <div class="mb-5 flex items-center gap-3 rounded-lg border border-[#acd1c0] bg-[#edf7f1] px-4 py-3 text-sm font-semibold text-[#285c49]">
                    <span class="h-2 w-2 rounded-full bg-[#36a269]"></span>{{ session('status') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-5 rounded-lg border border-[#e5baa9] bg-[#fff3ed] px-4 py-3 text-sm text-[#783620]">
                    @foreach ($errors->all() as $error)<p class="font-semibold">{{ $error }}</p>@endforeach
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
