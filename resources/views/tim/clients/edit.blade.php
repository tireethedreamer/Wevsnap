@extends('layouts.tim')
@php($teamActive = 'bookings')
@section('title', 'Ubah Kontak Pelanggan — Wevsnap')
@section('content')
<section class="work-page"><h1>Ubah Kontak Pelanggan</h1><p class="team-dashboard-intro">Perubahan ini berlaku pada seluruh booking milik pelanggan ini. Pastikan kontak sudah dikonfirmasi secara manual.</p>
    <form method="POST" action="{{ route('tim.clients.update', $client) }}" class="team-panel team-operation-form">@csrf
        <x-tim.field name="nama" label="Nama pelanggan" :value="$client->nama" maxlength="100" />
        <x-tim.field name="nomor_whatsapp" label="Nomor WhatsApp" :value="$client->nomor_whatsapp" maxlength="25" type="tel" />
        <button class="team-primary">Simpan kontak</button>
    </form>
</section>
@endsection
