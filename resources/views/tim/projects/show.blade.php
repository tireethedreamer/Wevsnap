@extends('layouts.tim')
@php
    $dashboardPeran = in_array(auth()->user()?->role, ['owner', 'admin'], true) ? auth()->user()->role : 'admin';
    $teamActive = 'monitoring';
    $ops = require resource_path('data/team-operations.php');
    $teamBackUrl = ($ops['url'])($teamRoutes['monitoring'] ?? null) ?? route('beranda');
@endphp
@section('title', 'Detail Booking & Progres — Wevsnap')
@section('content')
<div class="ops-page"><h1>Detail Booking & Progres</h1><p class="team-dashboard-intro">Ringkasan proyek, brief, dan riwayat pekerjaan tim.</p>
    @if (!empty($project))
        <section class="team-panel ops-project-detail" data-stage="{{ $project['tahap'] ?? '' }}"><h2>{{ $project['nama_proyek'] ?? 'Nama belum tersedia' }}</h2><p class="ops-status">{{ $ops['stages'][$project['tahap'] ?? ''] ?? $ops['project_statuses'][$project['status_proyek'] ?? ''] ?? 'Status belum tersedia' }}</p><x-tim.operations.progress :value="$project['persentase_progres'] ?? null" />
            <h3>Informasi Booking & Brief</h3><x-tim.operations.facts :items="['Proyek' => $project['nama_proyek'] ?? null, 'Jenis acara' => $project['jenis_acara'] ?? null, 'Paket layanan' => $project['paket'] ?? null, 'Tanggal acara' => $project['tanggal_acara'] ?? null, 'Lokasi' => $project['lokasi'] ?? null, 'PIC / Kru' => $project['kru'] ?? null, 'Deadline' => $project['deadline'] ?? null, 'Brief' => $project['brief'] ?? null]" />
        </section>
        <x-tim.work.history :entries="$riwayatProgres ?? []" />
        <x-tim.work.history :entries="$catatanEditor ?? []" title="Catatan Editor" empty="Catatan Editor belum tersedia." />
    @else<p class="team-empty ops-empty" role="status">Detail proyek belum tersedia.</p>@endif
</div>
@endsection
