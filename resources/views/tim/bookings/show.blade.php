@extends('layouts.tim')
@php
    $dashboardPeran = in_array(auth()->user()?->role, ['owner', 'admin'], true) ? auth()->user()->role : 'admin';
    $teamActive = 'inbox';
    $ops = require resource_path('data/team-operations.php');
    $teamBackUrl = ($ops['url'])($teamRoutes['inbox'] ?? null) ?? route('beranda');
@endphp
@section('title', 'Detail Permintaan Booking — Wevsnap')
@section('content')
<div class="ops-page"><h1>Detail Permintaan Booking</h1><p class="team-dashboard-intro">Periksa informasi pelanggan, jadwal, dan kru sebelum memberi keputusan.</p>
    @if (!empty($booking))
        <div class="ops-booking-detail-grid"><section class="team-panel"><h2>{{ $booking['nama_pelanggan'] ?? 'Nama belum tersedia' }}</h2>
            <x-tim.operations.facts :items="['Calon pelanggan' => $booking['nama_pelanggan'] ?? null, 'Jenis acara' => $booking['jenis_acara'] ?? null, 'Tanggal yang diminta' => $booking['tanggal_diminta'] ?? null, 'Waktu acara' => $booking['waktu_mulai'] ?? null, 'Paket' => $booking['paket'] ?? null, 'Kru yang diminta' => $booking['kru'] ?? null, 'Nomor WhatsApp' => $booking['nomor_whatsapp'] ?? null, 'Lokasi' => $booking['lokasi'] ?? null, 'Catatan pelanggan' => $booking['catatan'] ?? null]" />
            <x-tim.operations.conflict :value="$booking['bentrok'] ?? null" />
            @if (!empty($booking['tanggal_final']))<p class="team-notice">Jadwal final: {{ $booking['tanggal_final'] }}, {{ $booking['waktu_mulai'] }}–{{ $booking['waktu_selesai'] }} WIB</p>@endif
            @if (!empty($booking['keterangan_bentrok']))<p class="ops-muted">{{ $booking['keterangan_bentrok'] }}</p>@endif
        </section><x-tim.operations.decision :booking="$booking" :contract="$decisionContract ?? []" :errors="$errors ?? new \Illuminate\Support\ViewErrorBag" :calendar-url="($ops['url'])($teamRoutes['calendar'] ?? null)" /></div>
    @else<p class="team-empty ops-empty" role="status">Detail booking belum tersedia.</p>@endif
    @if (!empty($booking) && ($booking['status_booking'] ?? '') === 'menunggu_konfirmasi')
        <x-tim.booking-code />
        <form action="{{ route('tim.bookings.alternative', $booking['id']) }}" method="POST" class="team-panel team-operation-form">
            @csrf
            <h2>Tawarkan tanggal alternatif</h2><p class="ops-muted">Hubungi pelanggan melalui WhatsApp secara manual. Menyimpan alternatif tidak menyetujui booking.</p>
            <x-tim.field name="tanggal_alternatif" label="Tanggal alternatif" type="date" :value="$booking['tanggal_alternatif'] ?? ''" :min="now('Asia/Jakarta')->toDateString()" />
            <button class="team-secondary">Catat alternatif</button>
        </form>
    @endif
    @if (!empty($booking) && ($booking['status_booking'] ?? '') === 'disetujui')
        <x-tim.booking-code :code="$booking['kode_booking'] ?? null" :whatsapp="$booking['nomor_whatsapp'] ?? null" />
        <a class="team-primary" href="{{ !empty($booking['proyek_id']) ? route('tim.projects.show', $booking['proyek_id']) : route('tim.projects.create', ['booking' => $booking['id']]) }}">{{ !empty($booking['proyek_id']) ? 'Buka proyek' : 'Buat proyek dari booking' }} →</a>
    @endif
    @if (!empty($booking['alasan_penolakan']))<p class="team-notice">Alasan penolakan: {{ $booking['alasan_penolakan'] }}</p>@endif
</div>
@endsection
