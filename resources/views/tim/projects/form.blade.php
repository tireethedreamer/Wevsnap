@extends('layouts.tim')
@php($teamActive = 'monitoring')
@section('title', 'Kelola Proyek — Wevsnap')
@section('content')
<section class="work-page"><h1>{{ $record ? 'Ubah Proyek & Brief' : 'Buat Proyek' }}</h1><p class="team-dashboard-intro">Proyek hanya dibuat untuk booking yang telah disetujui dan memiliki jadwal final.</p>
    <form action="{{ $record ? route('tim.projects.update', $record) : route('tim.projects.store') }}" method="POST" class="team-panel team-operation-form">
        @csrf
        @unless ($record)
            <div class="work-field"><label for="project-booking">Booking disetujui</label><select id="project-booking" name="booking_id" required><option value="">Pilih booking</option>@foreach ($bookings as $booking)<option value="{{ $booking->id }}" @selected((string) old('booking_id', $selectedBooking ?? '') === (string) $booking->id)>{{ $booking->klien->nama }} · {{ $booking->jenis_acara }} · {{ $booking->tanggal_diminta->toDateString() }}</option>@endforeach</select></div>
        @endunless
        <x-tim.field name="nama_proyek" label="Nama proyek" :value="$record?->nama_proyek" maxlength="255" />
        <x-tim.field name="brief" label="Brief produksi" :value="$record?->brief" type="textarea" maxlength="10000" :required="false" />
        <x-tim.field name="keluaran_video" label="Keluaran yang disepakati" :value="$record?->keluaran_video" type="textarea" maxlength="5000" :required="false" />
        <x-tim.field name="catatan" label="Catatan internal" :value="$record?->catatan" type="textarea" maxlength="5000" :required="false" />
        <div class="work-field"><label for="project-status">Status proyek</label><select id="project-status" name="status_proyek" required>@foreach (['belum_dimulai' => 'Belum Dimulai', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'] as $key => $label)<option value="{{ $key }}" @selected(old('status_proyek', $record?->status_proyek ?? 'belum_dimulai') === $key)>{{ $label }}</option>@endforeach</select><p class="ops-muted">Status selesai memerlukan seluruh penugasan selesai.</p></div>
        <button class="team-primary">Simpan proyek</button>
    </form>
</section>
@endsection
