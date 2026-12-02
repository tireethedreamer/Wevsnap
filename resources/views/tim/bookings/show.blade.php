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
            @if (!empty($booking['keterangan_bentrok']))<p class="ops-muted">{{ $booking['keterangan_bentrok'] }}</p>@endif
        </section><x-tim.operations.decision :booking="$booking" :contract="$decisionContract ?? []" :errors="$errors ?? new \Illuminate\Support\ViewErrorBag" :calendar-url="($ops['url'])($teamRoutes['calendar'] ?? null)" /></div>
    @else<p class="team-empty ops-empty" role="status">Detail booking belum tersedia.</p>@endif
</div>
@endsection
