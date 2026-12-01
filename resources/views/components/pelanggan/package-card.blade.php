@props(['paket', 'presentation' => 'home'])
@php
    $variant = match ($paket->nama_paket) {
        'Sapphire Moment' => 'sapphire',
        'Emerald Moment' => 'emerald',
        'Diamond Moment' => 'diamond',
        default => null,
    };
    $isDemo = str_contains(mb_strtoupper((string) $paket->deskripsi), '[DEMO]');
@endphp
<article @class(['package-card', 'package-'.$variant => $variant !== null, 'package-card-catalog' => $presentation === 'catalog'])>
    @if ($presentation === 'catalog')
        <div class="catalog-brand" aria-hidden="true"><span>WEVSNAP</span><span>{{ mb_strtoupper($paket->nama_paket) }}</span></div>
    @endif
    <div class="package-header">
        @if ($presentation === 'catalog')
            <span class="catalog-ornaments" aria-hidden="true"><img src="{{ asset('images/wevsnap/catalog-circle.svg') }}" alt=""><img src="{{ asset('images/wevsnap/catalog-circle-small.svg') }}" alt=""></span>
        @endif
        <p class="package-brand">WEVSNAP</p>
        <h3 class="package-name">{{ $paket->nama_paket }}</h3>
        @if ($variant)
            <span class="package-gem" aria-hidden="true"><img src="{{ asset('images/wevsnap/'.$variant.'.svg') }}" width="30" height="30" alt=""></span>
        @endif
        <p class="package-price"><x-pelanggan.package-price :value="$paket->harga" :demo="$isDemo" /></p>
    </div>
    <div class="package-body">
        @if ($isDemo)
            <p class="package-demo">Data demo · bukan penawaran resmi</p>
        @endif
        <p class="package-mobile-price"><x-pelanggan.package-price :value="$paket->harga" :demo="$isDemo" /></p>
        <p class="package-duration">{{ ! $isDemo && $paket->durasi_jam > 0 ? 'Durasi '.$paket->durasi_jam.' jam' : 'Durasi belum dikonfirmasi' }}</p>
        <p class="package-description">{{ $paket->deskripsi ?: 'Rincian layanan belum tersedia.' }}</p>
        <a href="{{ route('paket.show', ['paket' => $paket->id]) }}" class="package-detail">Lihat detail paket <span aria-hidden="true">→</span><span class="sr-only"> {{ $paket->nama_paket }}</span></a>
    </div>
</article>
