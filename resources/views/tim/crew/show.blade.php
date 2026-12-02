@extends('layouts.tim')
@php
    $dashboardPeran = in_array(auth()->user()?->role, ['owner', 'admin'], true) ? auth()->user()->role : 'admin'; $teamActive = 'crew';
    $ops = require resource_path('data/team-operations.php'); $work = require resource_path('data/team-work.php');
    $teamBackUrl = ($ops['url'])($teamRoutes['crew'] ?? null) ?? route('beranda');
@endphp
@section('title', 'Detail Anggota Tim — Wevsnap')
@section('content')
<div class="work-page"><h1>Detail Anggota Tim</h1><p class="team-dashboard-intro">Profil kru dan pembagian tugas saat ini.</p>
    @if (!empty($member))
        @php($memberName = $member['nama'] ?? $member['name'] ?? 'Nama belum tersedia')
        <div class="work-two-columns"><section class="team-panel work-member-detail"><x-tim.work.avatar :name="$memberName" :url="$member['foto_url'] ?? null" /><h2>{{ $memberName }}</h2><x-tim.operations.facts :items="['Nama' => $memberName, 'Peran' => $work['roles'][$member['role'] ?? ''] ?? null, 'Status' => $member['status_label'] ?? (isset($member['aktif']) && is_bool($member['aktif']) ? ($member['aktif'] ? 'Aktif' : 'Nonaktif') : null), 'Penugasan' => $member['proyek_ringkas'] ?? null]" />
            <h3>Proyek yang ditangani</h3>@forelse ($penugasanAnggota ?? [] as $entry)<article class="work-entry"><h4>{{ $entry['nama_proyek'] ?? 'Proyek belum tersedia' }}</h4><p>{{ $entry['nama_tugas'] ?? 'Tugas belum tersedia' }}</p><p class="ops-muted">Deadline: {{ $entry['deadline'] ?? 'Belum tersedia' }}</p></article>@empty<p class="team-empty">Data penugasan anggota belum tersedia.</p>@endforelse
        </section>@if ($canManageMember ?? true)<x-tim.work.form kind="crew" :record="$member" :contract="$memberContract ?? []" :errors="$errors ?? new \Illuminate\Support\ViewErrorBag" />@else<p class="team-notice">Perubahan akun Owner/Admin hanya dapat dilakukan Owner.</p>@endif</div>
    @else<p class="team-empty ops-empty" role="status">Detail anggota belum tersedia.</p>@endif
</div>
@endsection
