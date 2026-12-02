@extends('layouts.tim-auth')
@section('title', 'Login Tim — Wevsnap')
@section('content')
@php
    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag;
    // Integration values must come from the backend, never from a role selector.
    $identifier = ($authContract['identifier'] ?? null) === 'username' ? 'username' : 'email';
    $loginRoute = app('router')->getRoutes()->getByName($authContract['login_route'] ?? '');
    $loginReady = $loginRoute && in_array('POST', $loginRoute->methods(), true);
    $successRoute = app('router')->getRoutes()->getByName($authContract['success_route'] ?? '');
    $loginConfig = ['identifier' => $identifier, 'endpoint' => $loginReady ? route($loginRoute->getName()) : null,
        'successUrl' => $successRoute && in_array('GET', $successRoute->methods(), true) ? route($successRoute->getName()) : null,
        'errors' => array_filter(['identifier' => $errors->first($identifier), 'password' => $errors->first('password')])];
@endphp
<main id="konten-tim" class="team-login" x-data="teamLogin(@js($loginConfig))" :class="{ 'team-login-selected': selectedRole }">
    <section class="team-login-brand" aria-label="Wevsnap Creative Workspace">
        <div class="team-login-logo"><img src="{{ asset('images/wevsnap/team/login-logo.svg') }}" alt="Wevsnap"></div>
        <p class="team-login-eyebrow">CREATIVE WORKSPACE</p>
        <h2>Satu tempat untuk semua proyek.</h2>
        <p class="team-login-description">Atur booking, jadwal, brief, pekerjaan tim, dan pengiriman dengan lebih rapi.</p>
        <p class="team-login-workflow">WORKFLOW INTERNAL • OWNER / ADMIN / EDITOR</p>
    </section>
    <section class="team-login-content">
        <div x-show="!selectedRole">
            <h1>Portal Tim Wevsnap</h1>
            <p class="team-login-intro">Pilih peran untuk melanjutkan ke formulir login.</p>
            <h2 class="team-login-pick-label">Pilih akun tim</h2>
            <div class="team-login-roles">
                @foreach (['owner' => 'Owner', 'admin' => 'Admin', 'editor' => 'Videografer / Editor'] as $key => $label)
                    <button type="button" x-ref="{{ $key }}" @click="choose('{{ $key }}')" class="{{ $key === 'owner' ? 'team-primary team-login-owner' : 'team-secondary' }}">{{ $label }}</button>
                @endforeach
            </div>
            <p class="team-login-customer-label">Ingin melihat layanan Wevsnap?</p>
            <a href="{{ route('beranda') }}" class="team-secondary">Lihat website pelanggan</a>
        </div>
        <div x-cloak x-show="selectedRole">
            <h1 x-text="'Login ' + (labels[selectedRole] || 'Tim')">Login Tim</h1>
            <p class="team-login-intro">Masuk untuk melihat proyek, jadwal, dan pekerjaan tim.</p>
            <form x-ref="form" method="POST" @if ($loginReady) action="{{ route($loginRoute->getName()) }}" @endif @submit.prevent="submit()" :aria-busy="submitting">
                @csrf
                <label for="team-identifier">{{ $identifier === 'username' ? 'Nama pengguna' : 'Email' }}</label>
                <input id="team-identifier" x-ref="identifier" @if ($loginReady) name="{{ $identifier }}" @endif type="{{ $identifier === 'username' ? 'text' : 'email' }}" autocomplete="username" maxlength="255" value="{{ old($identifier) }}" placeholder="{{ $identifier === 'username' ? 'Masukkan nama pengguna' : 'Masukkan email' }}" required :readonly="submitting" :aria-invalid="Boolean(errors.identifier)" aria-describedby="team-identifier-error" @keydown.enter.prevent="submit()">
                <p id="team-identifier-error" class="team-field-error" aria-live="polite" x-text="errors.identifier || ''">{{ $errors->first($identifier) }}</p>
                <label for="team-password">Kata sandi</label>
                <div class="team-password-control">
                    <input id="team-password" x-ref="password" @if ($loginReady) name="password" @endif type="password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" placeholder="Masukkan kata sandi" required :readonly="submitting" :aria-invalid="Boolean(errors.password)" aria-describedby="team-password-error" @keydown.enter.prevent="submit()">
                    <button type="button" @click="showPassword = !showPassword" :aria-pressed="showPassword" aria-controls="team-password" :disabled="submitting" x-text="showPassword ? 'Sembunyikan' : 'Tampilkan'">Tampilkan</button>
                </div>
                <p id="team-password-error" class="team-field-error" aria-live="polite" x-text="errors.password || ''">{{ $errors->first('password') }}</p>
                <button type="{{ $loginReady ? 'submit' : 'button' }}" @unless ($loginReady) @click="submit()" @endunless class="team-primary team-login-submit" :disabled="submitting" x-text="submitting ? 'Memeriksa…' : 'Masuk →'">Masuk →</button>
                <p class="team-auth-message" role="status" aria-live="polite" x-text="message">@unless ($loginReady)Autentikasi tim belum tersedia.@endunless</p>
            </form>
            <p class="team-login-change-label">Ingin masuk sebagai peran lain?</p>
            <button type="button" class="team-secondary" @click="back()" :disabled="submitting">← Ganti akun</button>
        </div>
        @unless ($loginReady)<p class="team-integration-note">Layanan login tim belum tersedia. Hubungi Admin untuk informasi akses.</p>@endunless
        <noscript><p class="team-integration-note">Aktifkan JavaScript untuk memilih tampilan login. Pilihan peran tidak memberikan hak akses.</p></noscript>
    </section>
</main>
@endsection
