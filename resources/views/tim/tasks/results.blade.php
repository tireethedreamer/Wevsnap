@extends('layouts.tim')
@php
    $dashboardPeran = 'editor'; $teamActive = 'upload';
    $ops = require resource_path('data/team-operations.php');
    $taskVisible = auth()->id() !== null && !empty($task) && isset($task['pengguna_id']) && (string) $task['pengguna_id'] === (string) auth()->id();
    $teamBackUrl = ($taskVisible ? ($ops['url'])($workRoutes['task-show'] ?? null, $task['detail_params'] ?? []) : null) ?? ($ops['url'])($teamRoutes['tasks'] ?? null) ?? route('beranda');
@endphp
@section('title', 'Upload & Serah Hasil — Wevsnap')
@section('content')
<div class="work-page"><h1>Upload & Serah Hasil</h1><p class="team-dashboard-intro">Siapkan hasil dokumentasi dan tautan Google Drive/media eksternal untuk Admin.</p>
    @if ($taskVisible)<p class="work-section-title">{{ $task['nama_proyek'] ?? 'Proyek belum tersedia' }} · {{ $task['nama_tugas'] ?? 'Pekerjaan belum tersedia' }}</p><div class="work-two-columns"><x-tim.work.results :items="$hasilPekerjaan ?? []" /><x-tim.work.form kind="handoff" :record="$task" :contract="$handoffContract ?? []" :errors="$errors ?? new \Illuminate\Support\ViewErrorBag" /></div>
    @else<p class="team-empty ops-empty" role="status">Data hasil atau penugasan belum dapat diverifikasi.</p>@endif
</div>
@endsection
