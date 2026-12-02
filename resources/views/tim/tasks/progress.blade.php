@extends('layouts.tim')
@php
    $dashboardPeran = 'editor'; $teamActive = 'editing';
    $ops = require resource_path('data/team-operations.php'); $work = require resource_path('data/team-work.php');
    $taskVisible = auth()->id() !== null && !empty($task) && isset($task['pengguna_id']) && (string) $task['pengguna_id'] === (string) auth()->id();
    $teamBackUrl = ($taskVisible ? ($ops['url'])($workRoutes['task-show'] ?? null, $task['detail_params'] ?? []) : null) ?? ($ops['url'])($teamRoutes['tasks'] ?? null) ?? route('beranda');
@endphp
@section('title', 'Editing & Progres Pekerjaan — Wevsnap')
@section('content')
<div class="work-page"><h1>Editing & Progres Pekerjaan</h1><p class="team-dashboard-intro">Perbarui status, persentase, dan catatan pekerjaan yang ditugaskan kepadamu.</p>
    @if ($taskVisible)
        <div class="work-two-columns"><section class="team-panel work-editing-summary"><h2>{{ $task['nama_proyek'] ?? 'Proyek belum tersedia' }}</h2><p class="ops-muted">{{ $task['nama_tugas'] ?? 'Nama pekerjaan belum tersedia' }} · Deadline {{ $task['deadline'] ?? 'Belum tersedia' }}</p><h3>Penyelesaian pekerjaan</h3><x-tim.operations.progress :value="$task['persentase_progres'] ?? null" /><p class="work-task-status">{{ $work['task_statuses'][$task['status_pekerjaan'] ?? ''] ?? 'Status belum tersedia' }}</p>
            <h3>Kelengkapan pekerjaan</h3>@forelse ($checklist ?? [] as $entry)<article class="work-checklist"><span aria-hidden="true">{{ ($entry['selesai'] ?? null) === true ? '✓' : '○' }}</span><div><h4>{{ $entry['uraian'] ?? 'Uraian belum tersedia' }}</h4><p>{{ ($entry['selesai'] ?? null) === true ? 'Selesai' : (($entry['selesai'] ?? null) === false ? 'Belum selesai' : 'Status belum tersedia') }}</p></div></article>@empty<p class="team-empty">Checklist pekerjaan belum tersedia.</p>@endforelse
        </section><x-tim.work.form kind="progress" :record="$task" :contract="$progressContract ?? []" :errors="$errors ?? new \Illuminate\Support\ViewErrorBag" /></div>
        <x-tim.work.history :entries="$riwayatProgres ?? []" />
        @if (!empty($progressContract))
            <section class="team-panel team-operation-form"><h2>Perbarui checklist</h2>
                @forelse ($checklist ?? [] as $entry)
                    <form action="{{ route('tim.checklist.update', ['task' => $task['id'], 'checklist' => $entry['id']]) }}" method="POST" class="team-checklist-action">
                        @csrf
                        <input type="hidden" name="selesai" value="{{ $entry['selesai'] ? '0' : '1' }}">
                        <span>{{ $entry['uraian'] }}</span><button class="team-secondary">{{ $entry['selesai'] ? 'Tandai belum selesai' : 'Tandai selesai' }}</button>
                    </form>
                @empty<p class="team-empty">Belum ada checklist.</p>@endforelse
            </section>
        @endif
    @else<p class="team-empty ops-empty" role="status">Data pekerjaan belum tersedia atau penugasan tidak dapat diverifikasi.</p>@endif
</div>
@endsection
