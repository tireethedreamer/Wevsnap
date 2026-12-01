@extends('layouts.tim')
@php
    $dashboardPeran = 'editor'; $teamActive = 'tasks';
    $ops = require resource_path('data/team-operations.php'); $work = require resource_path('data/team-work.php');
    $teamBackUrl = ($ops['url'])($teamRoutes['dashboard'] ?? null) ?? route('beranda');
    // Presentation fails closed. Backend scoped queries/policies remain mandatory.
    $visibleTasks = collect($tugas ?? [])->filter(fn ($entry) => auth()->id() !== null && isset($entry['pengguna_id']) && (string) $entry['pengguna_id'] === (string) auth()->id());
    $entries = $visibleTasks->map(fn ($entry) => ['name' => ($entry['nama_tugas'] ?? '').' '.($entry['nama_proyek'] ?? ''), 'filter' => $entry['status_pekerjaan'] ?? ''])->values()->all();
@endphp
@section('title', 'Tugas Saya — Wevsnap')
@section('content')
<section class="work-page" x-data="workDirectory(@js(['entries' => $entries]))"><h1>Tugas Saya</h1><p class="team-dashboard-intro">Daftar penugasan dari Owner dan Admin untuk pekerjaanmu.</p>
    <div class="work-toolbar"><div><label class="sr-only" for="work-task-search">Cari tugas atau proyek</label><input id="work-task-search" type="search" x-model="query" placeholder="Cari tugas atau proyek"></div><div><label class="sr-only" for="work-task-filter">Filter status pekerjaan</label><select id="work-task-filter" x-model="filter"><option value="">Semua Tugas</option>@foreach ($work['task_statuses'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div></div>
    <div class="work-two-columns"><section class="team-panel work-task-list"><h2>Daftar pekerjaan</h2>
        @foreach ($visibleTasks as $entry)
            @php
                $url = ($ops['url'])($workRoutes['task-show'] ?? null, $entry['detail_params'] ?? []); $tag = $url ? 'a' : 'article';
                $queryName = ($entry['nama_tugas'] ?? '').' '.($entry['nama_proyek'] ?? '');
            @endphp
            <{{ $tag }} @if ($url) href="{{ $url }}" @endif class="work-task-card" x-show="matches(@js($queryName), @js($entry['status_pekerjaan'] ?? ''))"><div><h3>{{ $entry['nama_proyek'] ?? 'Proyek belum tersedia' }}</h3><p>{{ $entry['nama_tugas'] ?? 'Nama tugas belum tersedia' }}</p><p class="ops-muted">Deadline: {{ $entry['deadline'] ?? 'Belum tersedia' }}</p><p class="work-task-status">{{ $work['task_statuses'][$entry['status_pekerjaan'] ?? ''] ?? 'Status belum tersedia' }}</p></div><span class="work-task-arrow"><img src="{{ asset('images/wevsnap/team/operations/project-arrow.svg') }}" alt="{{ $url ? 'Buka detail pekerjaan' : 'Detail belum tersedia' }}"></span></{{ $tag }}>
        @endforeach
        <p class="team-empty" role="status" x-show="count === 0">{{ $visibleTasks->isEmpty() ? 'Data tugas yang ditugaskan kepadamu belum tersedia.' : 'Tidak ada tugas untuk pencarian ini.' }}</p>
    </section><aside class="team-focus work-guidance"><h2>Prioritas Pekerjaan</h2>@forelse ($prioritas ?? [] as $entry)<article><strong>{{ $entry['judul'] ?? 'Prioritas kerja' }}</strong><p>{{ $entry['catatan'] ?? '' }}</p>@if (!empty($entry['deadline']))<p>{{ $entry['deadline'] }}</p>@endif</article>@empty<p class="team-empty">Arahan prioritas pekerjaan belum tersedia. Periksa detail penugasan dari Admin.</p>@endforelse</aside></div>
</section>
@endsection
