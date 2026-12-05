<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Wevsnap — Dokumentasi momen berarti')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fonts(['dm-sans', 'cormorant-garamond'])
</head>
<body class="flex min-h-dvh flex-col bg-white">
    <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:text-brand">
        Lewati ke konten utama
    </a>
    <x-pelanggan.header />
    <main id="konten-utama" tabindex="-1" class="flex-1">
        @yield('content')
    </main>
    <x-pelanggan.footer />
    <x-pelanggan.floating-whatsapp />
</body>
</html>
