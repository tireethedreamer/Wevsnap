@props(['pakets'])
@php
    $packageOrder = ['Sapphire Moment' => 0, 'Emerald Moment' => 1, 'Diamond Moment' => 2];
    $visiblePackages = collect($pakets)->where('aktif', true)->sortBy(fn ($paket) => $packageOrder[$paket->nama_paket] ?? 3);
@endphp
<section class="home-packages" aria-labelledby="judul-paket">
    <h2 id="judul-paket" class="home-section-heading">Pilihan paket</h2>
    <p class="home-section-intro">Tiga paket pilihan untuk hari spesialmu.</p>
    @if ($visiblePackages->isEmpty())
        <p class="package-empty" role="status">Informasi paket belum tersedia. Silakan periksa kembali nanti.</p>
    @else
        <div class="package-grid">
            @foreach ($visiblePackages as $paket)
                <x-pelanggan.package-card :paket="$paket" />
            @endforeach
        </div>
    @endif
</section>
