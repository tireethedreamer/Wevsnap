@extends('layouts.pelanggan')

@section('title', 'Pilihan Paket — Wevsnap')

@section('content')
    <div class="customer-page package-catalog">
        <div class="customer-page-inner">
            <header class="page-intro">
                <p class="page-eyebrow">PAKET WEVSNAP</p>
                <h1 class="page-title">Pilih paket untuk <span class="block lg:inline">momen terbaikmu</span></h1>
                <p class="page-description"><span class="lg:hidden">Dokumentasi momen istimewa bersama Wevsnap.</span><span class="hidden lg:inline">Tiga pilihan paket Wevsnap: Sapphire, Emerald, dan Diamond. Pilih yang paling sesuai dengan acaramu.</span></p>
            </header>
            <x-pelanggan.package-grid :pakets="$pakets ?? []" presentation="catalog" />
            <aside class="customer-help" aria-labelledby="bantuan-paket">
                <h2 id="bantuan-paket">Masih bingung memilih paket?</h2>
                <p class="lg:hidden">Ceritakan kebutuhan acara dan konsep dokumentasimu kepada tim Wevsnap.</p>
                <p class="hidden lg:block">Kebutuhan acara, jadwal, ketersediaan kru, dan detail layanan dapat dikonsultasikan dengan Admin Wevsnap.</p>
            </aside>
        </div>
    </div>
@endsection
