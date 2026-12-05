@extends('layouts.tim')
@php
    $dashboardPeran = in_array(auth()->user()?->role, ['owner', 'admin'], true) ? auth()->user()->role : 'admin';
    $teamActive = 'monitoring';
    $ops = require resource_path('data/team-operations.php');
    $teamBackUrl = ($ops['url'])($teamRoutes['dashboard'] ?? null) ?? route('beranda');
    $projectConfig = ['today' => now('Asia/Jakarta')->toDateString()];
@endphp
@section('title', 'Monitoring Proyek — Wevsnap')
@section('content')
<section class="ops-page" x-data="opsProjects(@js($projectConfig))"><h1>Monitoring Proyek</h1><p class="team-dashboard-intro">Daftar proyek, penanggung jawab, tenggat, dan progres pekerjaan.</p>
    <a class="team-primary" href="{{ route('tim.projects.create') }}">Buat proyek dari booking →</a>
    <div class="ops-monitor-panel"><div class="ops-monitor-heading"><h2>Daftar proyek</h2><x-tim.operations.filter id="ops-project-filter" :include-project-statuses="true" /></div><p class="ops-muted">Urut berdasarkan deadline terdekat; tanggal yang belum tersedia diletakkan terakhir.</p>
        <div class="ops-project-cards" x-ref="cards">
            @foreach ($proyek ?? [] as $project)
                @php
                    $url = ($ops['url'])($operationRoutes['project-show'] ?? null, $project['detail_params'] ?? []);
                    $tag = $url ? 'a' : 'article'; $stage = $project['tahap'] ?? ''; $status = $project['status_proyek'] ?? '';
                @endphp
                <{{ $tag }} @if ($url) href="{{ $url }}" @endif class="ops-project-card" data-project-card data-project-id="{{ $project['id'] ?? '' }}" data-deadline="{{ $project['deadline'] ?? '' }}" data-stage="{{ $stage }}" data-status="{{ $status }}" x-show="matches(@js($stage), @js($status))">
                    <div class="ops-project-name"><h3>{{ $project['nama_proyek'] ?? 'Nama proyek belum tersedia' }}</h3><p>{{ $project['paket'] ?? 'Paket belum tersedia' }}</p></div><p class="ops-project-crew">{{ $project['kru'] ?? 'Kru belum tersedia' }}</p>
                    <div class="ops-project-date"><p>Deadline: {{ $project['deadline'] ?? 'Belum tersedia' }}</p><p class="ops-deadline-warning" x-text="notice(@js($project['deadline'] ?? null), @js($status))"></p></div>
                    <div class="ops-project-state"><span class="ops-status">{{ $ops['stages'][$stage] ?? $ops['project_statuses'][$status] ?? 'Status belum tersedia' }}</span><x-tim.operations.progress :value="$project['persentase_progres'] ?? null" :label="'Progres '.($project['nama_proyek'] ?? 'proyek')" /></div>
                    <span class="ops-project-arrow"><img src="{{ asset('images/wevsnap/team/operations/project-arrow.svg') }}" alt="{{ $url ? 'Buka detail proyek' : 'Detail belum tersedia' }}"></span>
                    @unless ($url)<p class="ops-muted">Navigasi detail belum tersedia.</p>@endunless
                </{{ $tag }}>
            @endforeach
        </div>
        <p class="team-empty ops-empty" role="status" x-show="count === 0">{{ empty($proyek) ? 'Data proyek belum tersedia.' : 'Tidak ada proyek untuk filter ini.' }}</p>
    </div>
</section>
@endsection
