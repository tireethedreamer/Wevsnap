@props(['variant' => 'desktop'])
@php
    $links = [
        ['route' => 'beranda', 'pattern' => 'beranda', 'label' => 'Beranda', 'key' => 'beranda'],
        ['route' => 'portofolio.index', 'pattern' => 'portofolio.*', 'label' => 'Portofolio', 'key' => 'portofolio'],
        ['route' => 'paket.index', 'pattern' => 'paket.*', 'label' => 'Paket', 'key' => 'paket'],
        ['route' => 'cek-progres.form', 'pattern' => 'cek-progres.*', 'label' => 'Cek Progres', 'key' => 'progres'],
    ];
    if ($variant === 'mobile') {
        $links = [$links[0], $links[2], $links[1], $links[3]];
        $links[1]['label'] = 'Pilihan Paket';
        $links[2]['label'] = 'Hasil Karya';
        $links[] = ['route' => 'booking.create', 'pattern' => 'booking.*', 'label' => 'Ajukan Booking', 'key' => 'booking'];
    } elseif ($variant === 'footer') {
        $links = [$links[2], $links[1], $links[3]];
        $links[1]['label'] = 'Karya';
    }
@endphp
<nav aria-label="{{ ['desktop' => 'Navigasi utama', 'mobile' => 'Navigasi menu pelanggan', 'footer' => 'Navigasi footer'][$variant] }}" class="navigation-{{ $variant }}">
    @foreach ($links as $link)
        <a href="{{ route($link['route']) }}"
           class="navigation-link nav-{{ $link['key'] }}"
           @if (request()->routeIs($link['pattern'])) aria-current="page" @endif
           @if ($variant === 'mobile') x-on:click="closeMenu()" @endif>
            <span>{{ $link['label'] }}</span>
            @if ($variant !== 'desktop') <span aria-hidden="true" class="text-[22px]">›</span> @endif
        </a>
    @endforeach
</nav>
