@props(['paket'])
@php
    $variant = match ($paket->nama_paket) {
        'Sapphire Moment' => 'sapphire',
        'Emerald Moment' => 'emerald',
        'Diamond Moment' => 'diamond',
        default => null,
    };
    $isDemo = str_contains(mb_strtoupper((string) $paket->deskripsi), '[DEMO]');
    $hasPrice = ! $isDemo && $paket->harga !== null && preg_match('/^\d+(?:\.\d{1,2})?$/', (string) $paket->harga) && preg_match('/[1-9]/', (string) $paket->harga);
    $price = null;
    if ($hasPrice) {
        // Format the decimal string without converting monetary values to floating point.
        [$whole, $fraction] = array_pad(explode('.', (string) $paket->harga, 2), 2, '00');
        $fraction = str_pad($fraction, 2, '0');
        $price = 'Rp'.preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole).($fraction === '00' ? '' : ','.$fraction);
    }
@endphp
<article @class(['package-card', 'package-'.$variant => $variant !== null])>
    <div class="package-header">
        <p class="package-brand">WEVSNAP</p>
        <h3 class="package-name">{{ $paket->nama_paket }}</h3>
        @if ($variant)
            <span class="package-gem" aria-hidden="true"><img src="{{ asset('images/wevsnap/'.$variant.'.svg') }}" width="30" height="30" alt=""></span>
        @endif
        <p class="package-price">{{ $price ?? 'Harga belum dikonfirmasi' }}</p>
    </div>
    <div class="package-body">
        @if ($isDemo)
            <p class="package-demo">Data demo · bukan penawaran resmi</p>
        @endif
        <p class="package-mobile-price">{{ $price ?? 'Harga belum dikonfirmasi' }}</p>
        <p class="package-duration">{{ ! $isDemo && $paket->durasi_jam > 0 ? 'Durasi '.$paket->durasi_jam.' jam' : 'Durasi belum dikonfirmasi' }}</p>
        <p class="package-description">{{ $paket->deskripsi ?: 'Rincian layanan belum tersedia.' }}</p>
        <a href="{{ route('paket.show', ['paket' => $paket->id]) }}" class="package-detail">Lihat detail paket <span aria-hidden="true">→</span><span class="sr-only"> {{ $paket->nama_paket }}</span></a>
    </div>
</article>
