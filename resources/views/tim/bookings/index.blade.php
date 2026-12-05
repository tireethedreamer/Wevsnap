@extends('layouts.tim')
@php
    $dashboardPeran = in_array(auth()->user()?->role, ['owner', 'admin'], true) ? auth()->user()->role : 'admin';
    $teamActive = 'inbox';
    $ops = require resource_path('data/team-operations.php');
    $entries = collect($bookings ?? [])->sortBy('tanggal_pengajuan');
    $teamBackUrl = ($ops['url'])($teamRoutes['dashboard'] ?? null) ?? route('beranda');
@endphp
@section('title', 'Booking Masuk — Wevsnap')
@section('content')
<a class="team-secondary" href="{{ route('tim.clients.index') }}">Kelola data pelanggan →</a>
<div class="ops-page"><h1>Permintaan Booking Masuk</h1><p class="team-dashboard-intro">Pilih calon pelanggan untuk meninjau tanggal, jam, dan kebutuhan kru.</p><p class="ops-muted ops-space">Urutan FIFO · permintaan masuk terdahulu di atas</p>
    <div class="ops-booking-list">
        @forelse ($entries as $entry)
            @php
                $url = ($ops['url'])($operationRoutes['booking-show'] ?? null, $entry['detail_params'] ?? []);
                $tag = $url ? 'a' : 'article';
            @endphp
            <{{ $tag }} @if ($url) href="{{ $url }}" @endif @class(['ops-booking-card', 'ops-card-conflict' => ($entry['bentrok'] ?? null) === true])>
                <div class="ops-card-heading"><h2>{{ $entry['nama_pelanggan'] ?? 'Nama belum tersedia' }}</h2><span class="ops-item-arrow" @unless ($url) aria-disabled="true" @endunless aria-label="{{ $url ? 'Buka detail booking' : 'Detail belum tersedia' }}">›</span></div>
                <p class="ops-muted">Masuk {{ $entry['tanggal_pengajuan'] ?? 'Waktu belum tersedia' }}</p><p>{{ $entry['tanggal_diminta'] ?? 'Tanggal belum tersedia' }} · {{ $entry['paket'] ?? 'Paket belum tersedia' }}</p>
                <p class="ops-status">{{ $ops['booking_statuses'][$entry['status_booking'] ?? ''] ?? 'Status belum tersedia' }}</p>
                <x-tim.operations.conflict :value="$entry['bentrok'] ?? null" />
                @unless ($url)<p class="ops-muted">Detail booking belum dapat dibuka.</p>@endunless
            </{{ $tag }}>
        @empty<p class="team-empty ops-empty" role="status">Data booking masuk belum tersedia.</p>@endforelse
    </div>
</div>
@endsection
