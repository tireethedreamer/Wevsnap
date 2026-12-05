@extends('layouts.pelanggan')
@section('title', 'Form Permintaan Booking — Wevsnap')
@section('content')
@php
    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag;
    $visiblePackages = collect($pakets ?? [])->where('aktif', true);
    $selectedPackage = (string) old('paket_layanan_id', $paketTerpilih->id ?? '');
    // Optional view data for future backend integration; no availability query or fixture here.
    $bookingConfig = [
        'today' => now('Asia/Jakarta')->toDateString(),
        'date' => old('tanggal_diminta', ''),
        'unavailableDates' => isset($tanggalTidakTersedia) ? array_values(collect($tanggalTidakTersedia)->all()) : null,
        'packageIds' => $visiblePackages->pluck('id')->map(fn ($id) => (string) $id)->values()->all(),
        'errors' => collect($errors->messages())->map(fn ($messages) => $messages[0])->all(),
    ];
@endphp
<div class="booking-page">
    <div class="booking-container" x-data="bookingForm(@js($bookingConfig))">
        <a href="{{ route('paket.index') }}" class="booking-back">← Kembali</a>
        <h1>Form Permintaan Booking</h1>
        <p class="booking-form-intro">Lengkapi informasi calon pelanggan dan acara. Tim Wevsnap akan menghubungimu melalui WhatsApp.</p>
        <form x-ref="form" action="{{ route('booking.store') }}" method="POST" @submit.prevent="review()" :aria-busy="submitting">
            @csrf
            <div class="booking-panel">
                <h2>Informasi calon pelanggan</h2>
                <div class="booking-fields">
                    <x-pelanggan.booking.field :errors="$errors" name="nama" label="Nama lengkap" placeholder="Masukkan nama pelanggan" autocomplete="name" maxlength="100" />
                    <x-pelanggan.booking.field :errors="$errors" name="nomor_whatsapp" label="Nomor WhatsApp" placeholder="Masukkan nomor WhatsApp" type="tel" maxlength="25" autocomplete="tel" inputmode="tel" />
                    <x-pelanggan.booking.field :errors="$errors" name="jenis_acara" label="Jenis acara" placeholder="Masukkan jenis acara" maxlength="100" />
                    <x-pelanggan.booking.calendar :errors="$errors" :availability-known="isset($tanggalTidakTersedia)" />
                    <x-pelanggan.booking.field :errors="$errors" name="lokasi" label="Lokasi acara" placeholder="Masukkan lokasi acara" />
                    <x-pelanggan.booking.field :errors="$errors" name="catatan" label="Catatan" placeholder="Tambahkan informasi acara jika diperlukan" type="textarea" :required="false" maxlength="2000" />
                </div>
                <fieldset class="booking-packages" aria-describedby="paket_layanan_id-error">
                    <legend>Pilih paket</legend>
                    @if ($visiblePackages->isEmpty())
                        <p class="booking-help" role="status">Informasi paket belum tersedia. Pengajuan booking belum dapat dikirim.</p>
                    @else
                        <div class="booking-package-options">
                            @foreach ($visiblePackages as $paket)
                                @php($variant = match ($paket->nama_paket) { 'Emerald Moment' => 'emerald', 'Sapphire Moment' => 'sapphire', 'Diamond Moment' => 'diamond', default => null })
                                <label class="booking-package">
                                    <input type="radio" name="paket_layanan_id" value="{{ $paket->id }}" @checked($selectedPackage === (string) $paket->id) required
                                        aria-describedby="paket_layanan_id-error" aria-invalid="{{ $errors->has('paket_layanan_id') ? 'true' : 'false' }}" :aria-invalid="Boolean(errors.paket_layanan_id)">
                                    @if ($variant)<img class="booking-package-gem" src="{{ asset('images/wevsnap/booking-'.$variant.'.svg') }}" width="14" height="14" alt="">@endif
                                    <span>{{ $paket->nama_paket }}</span>
                                    <span class="booking-package-price"><x-pelanggan.package-price :value="$paket->harga" :demo="str_contains(mb_strtoupper((string) $paket->deskripsi), '[DEMO]')" /></span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    <p id="paket_layanan_id-error" class="booking-error" aria-live="polite" x-text="errors.paket_layanan_id || ''">@error('paket_layanan_id'){{ $message }}@enderror</p>
                </fieldset>
                <p class="booking-help">Pilih salah satu paket. Harga dan ketersediaan jadwal akan dikonfirmasi oleh Admin.</p>
                <noscript><p class="booking-help">Kalender interaktif dan dialog memerlukan JavaScript. Form tetap dapat dikirim ke server dan akan menampilkan konfirmasi pengajuan.</p></noscript>
            </div>
            <div class="booking-actions booking-main-actions">
                <a href="{{ route('paket.index') }}" class="booking-secondary">Batal</a>
                <button type="submit" class="booking-primary" @disabled($visiblePackages->isEmpty()) :disabled="submitting || submitted || packageIds.length === 0" x-text="submitted ? 'Permintaan Terkirim' : (submitting ? 'Mengirim…' : 'Kirim Permintaan')">Kirim Permintaan</button>
            </div>
        </form>
        <x-pelanggan.booking.dialog />
    </div>
</div>
@endsection
