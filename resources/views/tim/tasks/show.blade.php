@extends('layouts.tim')
@php
    $dashboardPeran = 'editor'; $teamActive = 'brief';
    $ops = require resource_path('data/team-operations.php'); $work = require resource_path('data/team-work.php');
    $teamBackUrl = ($ops['url'])($teamRoutes['tasks'] ?? null) ?? route('beranda');
    $taskVisible = auth()->id() !== null && !empty($task) && isset($task['pengguna_id']) && (string) $task['pengguna_id'] === (string) auth()->id();
@endphp
@section('title', 'Detail Pekerjaan & Brief — Wevsnap')
@section('content')
<div class="work-page"><h1>Detail Pekerjaan & Brief</h1><p class="team-dashboard-intro">Informasi pekerjaan, kebutuhan produksi, dan arahan dari Admin.</p>
    @if ($taskVisible)
        <div class="work-two-columns"><section class="team-panel work-task-detail"><h2>{{ $task['nama_proyek'] ?? 'Proyek belum tersedia' }}</h2><x-tim.operations.facts :items="['Pekerjaan' => $task['nama_tugas'] ?? null, 'Tahap progres pelanggan' => $task['tahap_label'] ?? null, 'Deskripsi' => $task['deskripsi'] ?? null, 'Status pekerjaan' => $work['task_statuses'][$task['status_pekerjaan'] ?? ''] ?? null, 'Deadline' => $task['deadline'] ?? null, 'Penanggung jawab' => $task['penanggung_jawab'] ?? null, 'Rundown' => $task['rundown'] ?? null, 'Lokasi acara' => $task['lokasi'] ?? null, 'Brief' => $task['brief'] ?? null]" /><x-tim.operations.progress :value="$task['persentase_progres'] ?? null" label="Progres pekerjaan" />
        </section><aside class="team-focus work-guidance"><h2>Kesiapan Produksi</h2><p>Periksa kebutuhan penugasan dan konfirmasikan kendala kepada Admin.</p>
            @php
                $progressUrl = ($ops['url'])($workRoutes['task-progress'] ?? null, $task['detail_params'] ?? []);
                $resultsUrl = ($ops['url'])($workRoutes['task-results'] ?? null, $task['detail_params'] ?? []);
            @endphp
            @if ($progressUrl)<a class="team-primary" href="{{ $progressUrl }}">Perbarui progres →</a>@else<p class="team-empty">Halaman pembaruan belum tersedia.</p>@endif
            @if ($resultsUrl)<a class="team-secondary" href="{{ $resultsUrl }}">Lihat hasil pekerjaan →</a>@else<p class="team-empty">Halaman hasil belum tersedia.</p>@endif
        </aside></div>
        <x-tim.work.history :entries="$riwayatProgres ?? []" />
    @else<p class="team-empty ops-empty" role="status">Detail pekerjaan belum tersedia atau penugasan tidak dapat diverifikasi.</p>@endif
</div>
@endsection
