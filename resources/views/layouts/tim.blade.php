<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Portal Tim — Wevsnap')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fonts(['dm-sans', 'cormorant-garamond'])
</head>
@php
    $user = auth()->user();
    $actualRole = $user?->getAttribute('role');
    $peran = $dashboardPeran ?? '';
    $canPresent = $user && (($peran === 'editor' && $actualRole === 'editor') || (in_array($peran, ['owner', 'admin'], true) && in_array($actualRole, ['owner', 'admin'], true)));
    $ui = require resource_path('data/team.php');
    $name = $user?->getAttribute('nama') ?: ($user?->getAttribute('name') ?: 'Pengguna internal');
@endphp
<body class="team-portal-body" x-data="teamPortal" @resize.window.debounce.150ms="resize()">
    <a href="#konten-tim" class="team-skip">Lewati ke konten utama</a>
    {{-- Presentation guard only. Backend auth middleware, role/policies and scoped queries are mandatory before publishing routes. --}}
    @if (!$canPresent)
        <main id="konten-tim" class="team-access-unavailable"><h1>Portal Tim belum tersedia</h1><p>Masuk melalui layanan autentikasi tim yang sah untuk mengakses dashboard sesuai peran.</p><a class="team-secondary" href="{{ route('beranda') }}">← Kembali ke website pelanggan</a></main>
    @else
        <aside class="team-sidebar" aria-label="Sidebar Portal Tim">
            <div class="team-sidebar-brand"><div class="team-sidebar-logo"><img src="{{ asset('images/wevsnap/team/sidebar-logo.svg') }}" alt="Wevsnap"></div><div><strong>WEVSNAP</strong><span>STUDIO PANEL</span></div></div>
            <p class="team-sidebar-label">MENU {{ strtoupper($peran) }}</p>
            <x-tim.navigation :peran="$peran" :routes="$teamRoutes ?? []" :active="$teamActive ?? 'dashboard'" />
            <div class="team-sidebar-bottom"><x-tim.logout :route-name="$authContract['logout_route'] ?? null" /><div class="team-user-card"><span class="team-initials" aria-hidden="true">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span><div><strong>{{ $name }}</strong><span>Peran: {{ $ui['roles'][$actualRole] }}</span></div></div></div>
        </aside>
        <div class="team-main">
            <header class="team-header">
                <div><strong>WEVSNAP</strong><span>PORTAL TIM / {{ strtoupper($peran) }}</span></div>
                <button type="button" class="team-menu-toggle" x-ref="menuToggle" @click="openMenu()" :aria-expanded="menuOpen" aria-controls="team-mobile-menu" aria-label="Buka menu tim"><img src="{{ asset('images/wevsnap/team/menu.svg') }}" alt=""></button>
                <details class="team-profile" @click.outside="$el.open = false" @keydown.escape.stop.prevent="$el.open = false; $el.querySelector('summary').focus()">
                    <summary aria-label="Menu profil"><span class="team-initials" aria-hidden="true">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span><span class="team-profile-label">Profil</span></summary>
                    <div class="team-profile-panel"><strong>{{ $name }}</strong><p>Peran: {{ $ui['roles'][$actualRole] }}</p><x-tim.logout :route-name="$authContract['logout_route'] ?? null" /></div>
                </details>
            </header>
            <main id="konten-tim" tabindex="-1" class="team-content">
                <a href="{{ $teamBackUrl ?? route('beranda') }}" class="team-back"><img src="{{ asset('images/wevsnap/team/back.svg') }}" alt="">Kembali</a>
                <p x-cloak x-show="notice" x-text="notice" class="team-notice" role="status"></p>
                @if (session('status'))<p class="team-notice" role="status">{{ session('status') }}</p>@endif
                @if (isset($errors) && $errors->any())<div class="team-notice" role="alert"><p>Periksa kembali isian berikut:</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                @yield('content')
            </main>
        </div>
        <dialog id="team-mobile-menu" class="team-mobile-menu" x-ref="menu" aria-labelledby="team-menu-title" @close="menuClosed()" @cancel="menuClosed()" @click="if ($event.target === $el) closeMenu()">
            <div class="team-mobile-menu-panel"><div class="team-menu-heading"><h2 id="team-menu-title">Menu {{ $ui['roles'][$peran] }}</h2><button type="button" @click="closeMenu()" aria-label="Tutup menu tim">×</button></div><p>Peran: {{ $ui['roles'][$actualRole] }}</p><x-tim.navigation :peran="$peran" :routes="$teamRoutes ?? []" :active="$teamActive ?? 'dashboard'" /><x-tim.logout :route-name="$authContract['logout_route'] ?? null" /><p class="team-menu-notice" role="status" x-text="notice"></p></div>
        </dialog>
    @endif
</body>
</html>
