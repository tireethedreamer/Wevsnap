@extends('layouts.pelanggan')
@section('title', 'Permintaan Booking — Wevsnap')
@section('content')
<div class="booking-page">
    <section class="booking-receipt">
        @if (session('kode_booking'))
            <h1>Permintaanmu sudah terkirim</h1>
            <p>Kode booking: <strong>{{ session('kode_booking') }}</strong></p>
            <p>Status: Menunggu Konfirmasi</p>
            <p>Kami akan menghubungimu melalui WhatsApp untuk konfirmasi jadwal.</p>
            <a href="{{ route('cek-progres.form') }}" class="booking-primary">Cek Progres Proyek</a>
        @else
            <h1>Konfirmasi booking belum tersedia</h1>
            <p>Belum ada kode booking dari server. Pengiriman belum dapat dikonfirmasi.</p>
        @endif
        <a href="{{ route('beranda') }}" class="booking-secondary">Kembali ke Beranda</a>
    </section>
</div>
@endsection
