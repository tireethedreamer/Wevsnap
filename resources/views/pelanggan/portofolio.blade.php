@extends('layouts.pelanggan')
@section('title', 'Portofolio — Wevsnap')

@section('content')
    @php($works = require resource_path('data/gallery.php'))
    <div class="customer-page portfolio-page">
        <div class="customer-page-inner">
            <header class="page-intro">
                <p class="page-eyebrow lg:hidden">PORTOFOLIO WEVSNAP</p>
                <h1 id="judul-portofolio" class="page-title">Hasil karya Wevsnap</h1>
                <p class="page-description"><span class="lg:hidden">Kumpulan momen dari berbagai acara.</span><span class="hidden lg:inline">Kumpulan momen dari berbagai acara. Geser untuk melihat karya lainnya.</span></p>
            </header>
            <p id="petunjuk-portofolio" class="portfolio-hint"><span class="hidden lg:inline">10 FOTO &nbsp;•&nbsp; GESER KE SAMPING →</span><span class="sr-only">Galeri karya. Pada desktop, fokuskan area lalu gunakan tombol panah untuk menggeser.</span></p>
            <x-pelanggan.horizontal-scroll id="portofolio-karya" labelledby="judul-portofolio" describedby="petunjuk-portofolio" class="portfolio-gallery">
                @foreach ($works as [$caption, $imageAsset])
                    <li @class(['portfolio-card', 'portfolio-extra' => $loop->iteration > 6])>
                        <figure>
                            <div class="portfolio-media"><img src="{{ asset('images/wevsnap/gallery/'.$imageAsset.'.png') }}" alt="Dokumentasi Wevsnap — {{ $caption }}" loading="lazy" decoding="async"></div>
                            <figcaption><span class="portfolio-number" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span><span>{{ $caption }}</span></figcaption>
                        </figure>
                    </li>
                @endforeach
            </x-pelanggan.horizontal-scroll>
            <div class="portfolio-mobile-cta">
                <aside class="customer-help"><h2>Punya cerita yang ingin diabadikan?</h2><p>Tim Wevsnap siap mendokumentasikan momenmu.</p></aside>
                <a href="{{ route('booking.create') }}" class="booking-button">Ajukan Booking <span aria-hidden="true">→</span></a>
            </div>
            <a href="https://www.instagram.com/wevsnap/" target="_blank" rel="noopener noreferrer" class="instagram-button portfolio-instagram">More on Instagram <span aria-hidden="true">↗</span><span class="sr-only"> (tab baru)</span></a>
        </div>
    </div>
@endsection
