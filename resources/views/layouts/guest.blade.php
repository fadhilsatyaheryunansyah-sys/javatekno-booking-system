<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Javatekno') }}</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="auth-shell font-sans antialiased">
        <div class="mx-auto flex min-h-screen max-w-[1200px] flex-col items-center justify-center px-5 py-12">
            <a href="{{ route('search') }}" class="mb-6 flex items-center gap-3" aria-label="Javatekno, kembali ke pencarian">
                <span class="brand-ring" aria-hidden="true"></span>
                <span class="font-['Figtree'] text-sm font-semibold tracking-wide text-[#0B1220]">JAVATEKNO</span>
            </a>
            <section class="auth-card w-full max-w-md px-6 py-7 sm:px-8" aria-label="Autentikasi">
                {{ $slot }}
            </section>
        </div>
    </body>
</html>
