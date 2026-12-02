@php
    $works = require resource_path('data/gallery.php');
@endphp
<section class="home-gallery" aria-labelledby="judul-galeri">
    <h2 id="judul-galeri" class="home-section-heading">Hasil karya Wevsnap</h2>
    <p id="petunjuk-galeri" class="home-section-intro"><span class="lg:hidden">Geser untuk melihat karya lainnya →</span><span class="hidden lg:inline">Kumpulan momen dari berbagai acara. Geser untuk melihat karya lainnya.</span><span class="sr-only"> Gunakan tombol panah saat area galeri mendapat fokus.</span></p>
    <x-pelanggan.horizontal-scroll id="galeri-karya" labelledby="judul-galeri" describedby="petunjuk-galeri" class="gallery-scroll">
        @foreach ($works as [$caption, $imageAsset])
            <li class="gallery-card">
                <figure>
                    <div class="gallery-media">
                        <img src="{{ asset('images/wevsnap/gallery/'.$imageAsset.'.png') }}" alt="Dokumentasi Wevsnap — {{ $caption }}" class="gallery-image" loading="lazy" decoding="async">
                    </div>
                    <figcaption class="gallery-caption"><span class="gallery-number" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span><span>{{ $caption }}</span></figcaption>
                </figure>
            </li>
        @endforeach
    </x-pelanggan.horizontal-scroll>
    <a href="https://www.instagram.com/wevsnap/" target="_blank" rel="noopener noreferrer" class="instagram-button">More on Instagram <span aria-hidden="true">↗</span><span class="sr-only"> (tab baru)</span></a>
</section>
