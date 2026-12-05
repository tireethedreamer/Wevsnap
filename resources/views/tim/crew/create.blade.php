@extends('layouts.tim')
@php($teamActive = 'crew')
@section('title', 'Tambah Anggota Tim — Wevsnap')
@section('content')
<section class="work-page"><h1>Tambah Anggota Tim</h1><p class="team-dashboard-intro">Buat akun internal dan sampaikan kredensial melalui saluran pribadi.</p>
    <form action="{{ route('tim.crew.store') }}" method="POST" class="team-panel team-operation-form">
        @csrf
        <x-tim.field name="name" label="Nama anggota" maxlength="255" />
        <x-tim.field name="email" label="Email" type="email" maxlength="255" />
        <x-tim.field name="password" label="Kata sandi (minimal 12 karakter, huruf dan angka)" type="password" autocomplete="new-password" />
        <x-tim.field name="password_confirmation" label="Konfirmasi kata sandi" type="password" autocomplete="new-password" />
        <div class="work-field"><label for="crew-role">Peran</label><select id="crew-role" name="role">@foreach (auth()->user()->role === 'owner' ? ['owner' => 'Owner', 'admin' => 'Admin', 'editor' => 'Videografer / Editor'] : ['editor' => 'Videografer / Editor'] as $key => $label)<option value="{{ $key }}" @selected(old('role', 'editor') === $key)>{{ $label }}</option>@endforeach</select></div>
        <div class="work-field"><label for="crew-active">Status akun</label><select id="crew-active" name="aktif"><option value="1" @selected(old('aktif', '1') === '1')>Aktif</option><option value="0" @selected(old('aktif') === '0')>Nonaktif</option></select></div>
        <button class="team-primary">Buat akun internal</button>
    </form>
</section>
@endsection
