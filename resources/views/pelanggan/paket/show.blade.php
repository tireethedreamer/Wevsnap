@extends('layouts.pelanggan')
@php
    $selectedPackage = $paket ?? null;
    $available = $selectedPackage !== null && $selectedPackage->aktif && filled($selectedPackage->id);
    $isDemo = $available && str_contains(mb_strtoupper((string) $selectedPackage->deskripsi), '[DEMO]');
    $features = $available && ! $isDemo
        ? array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $selectedPackage->deskripsi))))
        : [];
@endphp

@section('title', $available ? $selectedPackage->nama_paket.' — Wevsnap' : 'Detail Paket — Wevsnap')

@section('content')
    <div class="customer-page package-detail-page">
        @if ($available)
            <div class="detail-shell">
                <a href="{{ route('paket.index') }}" class="detail-back"><span aria-hidden="true">←</span> Kembali ke paket</a>
                <header class="detail-hero">
                    <div class="detail-hero-copy">
                        <p class="detail-eyebrow">WEVSNAP &nbsp;/&nbsp; CONTENT CREATOR</p>
                        <h1>{{ $selectedPackage->nama_paket }}</h1>
                        <p class="detail-mobile-price"><x-pelanggan.package-price :value="$selectedPackage->harga" :demo="$isDemo" /></p>
                        <p class="detail-hero-description">{{ $isDemo ? 'Data demo · bukan penawaran resmi' : 'Informasi paket layanan Wevsnap.' }}</p>
                    </div>
                    <div class="detail-pattern" aria-hidden="true">
                        <div class="detail-rosettes">@for ($motif = 0; $motif < 42; $motif++)<img src="{{ asset('images/wevsnap/detail-rosette.svg') }}" alt="">@endfor</div>
                        <p>ESTD 2025</p>
                    </div>
                </header>
                <section class="detail-summary" aria-labelledby="ringkasan-paket">
                    <div><p>LAYANAN DOKUMENTASI</p><h2 id="ringkasan-paket">{{ $selectedPackage->nama_paket }}</h2></div>
                    <p class="detail-summary-price"><x-pelanggan.package-price :value="$selectedPackage->harga" :demo="$isDemo" /></p>
                </section>
                <section class="detail-features" aria-labelledby="fasilitas-paket">
                    <h2 id="fasilitas-paket">Yang kamu dapatkan</h2>
                    @if ($isDemo)<p class="detail-demo">Data demo · rincian layanan belum dikonfirmasi mitra.</p>@endif
                    <ul class="detail-feature-list">
                        @if (! $isDemo && $selectedPackage->durasi_jam > 0)
                            <li><span class="detail-check" aria-hidden="true">✓</span><span>Durasi {{ $selectedPackage->durasi_jam }} jam</span></li>
                        @endif
                        @foreach ($features as $feature)
                            <li><span class="detail-check" aria-hidden="true">✓</span><span>{{ $feature }}</span></li>
                        @endforeach
                    </ul>
                    @if ($features === [])<p class="detail-empty" role="status">Rincian fasilitas belum tersedia.</p>@endif
                </section>
                <aside class="detail-booking" aria-labelledby="ajukan-paket">
                    <h2 id="ajukan-paket">Siap mengabadikan momenmu?</h2>
                    <p>Pilih paket, lengkapi data acara, lalu tunggu konfirmasi jadwal dari Admin Wevsnap.</p>
                    <p>Pengajuan booking tidak otomatis disetujui.</p>
                    <a href="{{ route('booking.create', ['paket' => $selectedPackage->id]) }}" class="detail-booking-link"><span class="lg:hidden">Pilih {{ $selectedPackage->nama_paket }}</span><span class="hidden lg:inline">Ajukan Booking Sekarang</span><span aria-hidden="true">→</span></a>
                    <p class="detail-booking-note">Tanggal dan ketersediaan kru akan dikonfirmasi Admin.</p>
                </aside>
            </div>
        @else
            <section class="customer-page-inner detail-unavailable">
                <h1 class="page-title">Informasi paket belum tersedia.</h1>
                <p class="page-description" role="status">Silakan kembali ke daftar paket untuk memilih layanan yang tersedia.</p>
                <a href="{{ route('paket.index') }}" class="booking-button mt-6">Kembali ke paket</a>
            </section>
        @endif
    </div>
@endsection
