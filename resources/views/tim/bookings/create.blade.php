@extends('layouts.tim')
@php($teamActive = 'booking-create')
@section('title', 'Tambah Pengajuan Booking — Wevsnap')
@section('content')
<section class="work-page"><h1>Tambah Pengajuan Booking</h1><p class="team-dashboard-intro">Pengajuan internal tetap menunggu konfirmasi sebelum jadwal difiksasi.</p>
    <form action="{{ route('tim.bookings.store') }}" method="POST" class="team-panel team-operation-form">
        @csrf
        <div class="team-form-grid">
            <x-tim.field name="nama" label="Nama pelanggan" maxlength="100" autocomplete="name" />
            <x-tim.field name="nomor_whatsapp" label="Nomor WhatsApp" type="tel" maxlength="25" />
            <x-tim.field name="jenis_acara" label="Jenis acara" maxlength="100" />
            <x-tim.field name="tanggal_diminta" label="Tanggal diminta" type="date" :min="now('Asia/Jakarta')->toDateString()" />
        </div>
        <x-tim.field name="lokasi" label="Lokasi" maxlength="255" />
        <div class="work-field"><label for="booking-package">Paket layanan</label><select id="booking-package" name="paket_layanan_id" required><option value="">Pilih paket</option>@foreach ($pakets as $paket)<option value="{{ $paket->id }}" @selected((string) old('paket_layanan_id') === (string) $paket->id)>{{ $paket->nama_paket }}</option>@endforeach</select></div>
        <x-tim.field name="catatan" label="Catatan pelanggan" type="textarea" maxlength="2000" :required="false" />
        <button class="team-primary" @disabled($pakets->isEmpty())>Simpan pengajuan</button>
    </form>
</section>
@endsection
