@extends('layouts.pelanggan')
@section('title', 'Cek Progres — Wevsnap')
@section('content')
@php
    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag;
    $hasBooking = isset($booking) && $booking instanceof \App\Models\Booking;
    $notFound = !$hasBooking && !empty($pencarianDilakukan);
    $progressConfig = ['hasResult' => $hasBooking, 'searched' => !empty($pencarianDilakukan), 'fieldError' => $errors->first('kode_booking')];
@endphp
<div @class(['customer-progress-page', 'customer-progress-has-result' => $hasBooking]) x-data="customerProgress(@js($progressConfig))" :class="{ 'customer-progress-has-result': hasResult }">
    <div class="customer-progress-container">
        <a class="customer-progress-back" href="{{ route('cek-progres.form') }}" x-show="hasResult" @unless ($hasBooking) x-cloak @endunless>← Kembali ke pencarian</a>
        <h1><span class="lg:hidden" x-text="hasResult ? 'Status proyekmu' : 'Cek progres proyekmu'">{{ $hasBooking ? 'Status proyekmu' : 'Cek progres proyekmu' }}</span><span class="hidden lg:inline">Cek progres proyekmu</span></h1>
        <p class="customer-progress-intro">Pantau permintaan booking, sesi dokumentasi, editing, sampai hasil foto dan video siap dibagikan.</p>
        <div class="customer-progress-layout">
            <section class="customer-progress-search" aria-labelledby="judul-cari-booking">
                <h2 id="judul-cari-booking">Cari booking</h2>
                <p>Masukkan kode yang diberikan untuk booking kamu.</p>
                <form x-ref="form" action="{{ route('cek-progres.cek') }}" method="POST" @submit.prevent="search()" :aria-busy="loading">
                    @csrf
                    <label for="kode_booking">Kode booking</label>
                    <input x-ref="code" type="text" id="kode_booking" name="kode_booking" value="{{ old('kode_booking') }}" maxlength="255" required autocomplete="off" spellcheck="false" autocapitalize="off"
                        placeholder="Masukkan kode booking" aria-describedby="kode-booking-error kode-booking-help" aria-invalid="{{ $errors->has('kode_booking') ? 'true' : 'false' }}" :aria-invalid="Boolean(fieldError)" :readonly="loading">
                    <p id="kode-booking-error" class="customer-progress-field-error" aria-live="polite" x-text="fieldError">{{ $errors->first('kode_booking') }}</p>
                    <button type="submit" class="customer-progress-primary" :disabled="loading" x-text="loading ? 'Mencari…' : (hasResult ? 'Cari Ulang' : 'Lihat Progres →')">Lihat Progres →</button>
                </form>
                <p id="kode-booking-help" class="customer-progress-help">Gunakan kode booking yang diberikan Wevsnap. Jangan bagikan kode kepada orang lain.</p>
                <a class="customer-progress-help-link" href="#footer-kontak">Bantuan dan kontak Admin</a>
            </section>
            <section x-ref="output" id="hasil-progres" tabindex="-1" class="customer-progress-output" :class="{ 'customer-progress-idle': state === 'idle' && !hasResult }" aria-label="Hasil cek progres" :aria-busy="loading">
                <div x-show="!hasResult" @if ($hasBooking) x-cloak @endif class="customer-progress-message" :class="{ 'customer-progress-initial': state === 'idle', 'customer-progress-failure': ['invalid', 'not-found', 'error', 'unavailable'].includes(state) }" role="status" aria-live="polite">
                    <h2 x-text="title">{{ $notFound ? 'Booking tidak ditemukan' : 'Cek progres setelah memasukkan data' }}</h2>
                    <p x-text="message">{{ $notFound ? 'Kode booking tidak ditemukan atau belum dapat diverifikasi. Periksa kode dan hubungi Admin bila diperlukan.' : 'Masukkan kode booking pada formulir pencarian. Tahapan pengerjaan akan muncul setelah data booking diverifikasi.' }}</p>
                </div>
                <div x-ref="result">
                    <div data-progress-response data-progress-kind="{{ $hasBooking ? 'found' : (!empty($pencarianDilakukan) ? 'not-found' : 'empty') }}">
                        @if ($hasBooking)
                            <x-pelanggan.progress.result :booking="$booking" :tahapan="$tahapan ?? []" />
                        @endif
                    </div>
                </div>
                <a class="customer-progress-back-search" href="{{ route('cek-progres.form') }}" x-show="hasResult" @unless ($hasBooking) x-cloak @endunless>← Kembali ke pencarian</a>
            </section>
        </div>
    </div>
</div>
@endsection
