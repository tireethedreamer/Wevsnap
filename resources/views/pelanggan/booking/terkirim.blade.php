@extends('layouts.pelanggan')
@section('title', 'Permintaan Booking — Wevsnap')
@section('content')
<div class="booking-page">
    <section class="booking-receipt">
        @if ($pengajuanTerkirim ?? false)
            <h1>Permintaan berhasil dikirim</h1>
            <p>Status: Menunggu Konfirmasi</p>
            <p>Kami akan menghubungimu melalui WhatsApp untuk konfirmasi jadwal.</p>
            <div x-data x-init="$refs.success.showModal()"><dialog x-ref="success" class="booking-dialog" aria-labelledby="booking-success-title" @click="if ($event.target === $el) $el.close()"><div class="booking-dialog-content"><h2 id="booking-success-title">Permintaan berhasil dikirim</h2><p>Pengajuanmu sudah diterima dan menunggu konfirmasi Admin.</p><a href="{{ route('beranda') }}" class="booking-primary" autofocus>Kembali ke Beranda</a></div></dialog></div>
        @else
            <h1>Konfirmasi booking belum tersedia</h1>
            <p>Pengiriman belum dapat dikonfirmasi.</p>
        @endif
        <a href="{{ route('beranda') }}" class="booking-secondary">Kembali ke Beranda</a>
    </section>
</div>
@endsection
