@props(['pakets'])
<section class="home-packages" aria-labelledby="judul-paket">
    <h2 id="judul-paket" class="home-section-heading">Pilihan paket</h2>
    <p class="home-section-intro">Tiga paket pilihan untuk hari spesialmu.</p>
    <x-pelanggan.package-grid :pakets="$pakets" />
</section>
