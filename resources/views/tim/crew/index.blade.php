@extends('layouts.tim')
@php
    $dashboardPeran = in_array(auth()->user()?->role, ['owner', 'admin'], true) ? auth()->user()->role : 'admin';
    $teamActive = 'crew';
    $ops = require resource_path('data/team-operations.php'); $work = require resource_path('data/team-work.php');
    $teamBackUrl = ($ops['url'])($teamRoutes['dashboard'] ?? null) ?? route('beranda');
    $entries = collect($members ?? [])->map(fn ($member) => ['name' => $member['nama'] ?? $member['name'] ?? '', 'filter' => $member['role'] ?? ''])->values()->all();
@endphp
@section('title', 'Manajemen Kru — Wevsnap')
@section('content')
<a class="team-primary" href="{{ route('tim.crew.create') }}">Tambah anggota tim →</a>
<section class="work-page" x-data="workDirectory(@js(['entries' => $entries]))"><h1>Manajemen Kru</h1><p class="team-dashboard-intro">Profil anggota tim, proyek yang ditangani, dan koordinasi kru.</p>
    <div class="work-toolbar"><div><label class="sr-only" for="work-crew-search">Cari anggota</label><input id="work-crew-search" type="search" x-model="query" placeholder="Cari anggota tim"></div><div><label class="sr-only" for="work-crew-filter">Filter peran</label><select id="work-crew-filter" x-model="filter"><option value="">Semua Peran</option>@foreach ($work['roles'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div></div>
    <h2 class="work-section-title">Anggota Tim Wevsnap</h2><div class="work-crew-grid">
        @foreach ($members ?? [] as $member)
            @php
                $name = $member['nama'] ?? $member['name'] ?? 'Nama belum tersedia';
                $url = ($ops['url'])($workRoutes['member-show'] ?? null, $member['detail_params'] ?? []); $tag = $url ? 'a' : 'article';
            @endphp
            <{{ $tag }} @if ($url) href="{{ $url }}" @endif class="work-crew-card" x-show="matches(@js($name), @js($member['role'] ?? ''))">
                <x-tim.work.avatar :name="$name" :url="$member['foto_url'] ?? null" /><div class="work-crew-copy"><h3>{{ $name }}</h3><p>Peran: {{ $work['roles'][$member['role'] ?? ''] ?? 'Belum tersedia' }}</p><p class="ops-muted">{{ $member['proyek_ringkas'] ?? 'Informasi penugasan belum tersedia.' }}</p><p class="work-member-status">Status: {{ $member['status_label'] ?? (isset($member['aktif']) && is_bool($member['aktif']) ? ($member['aktif'] ? 'Aktif' : 'Nonaktif') : 'Belum tersedia') }}</p>@unless ($url)<p class="ops-muted">Detail anggota belum dapat dibuka.</p>@endunless</div>
            </{{ $tag }}>
        @endforeach
    </div><p class="team-empty ops-empty" role="status" x-show="count === 0">{{ empty($members) ? 'Data anggota tim belum tersedia.' : 'Tidak ada anggota untuk pencarian ini.' }}</p>
    <section class="team-panel work-activity"><h2>Aktivitas & Jadwal Tim</h2>@forelse ($aktivitasKru ?? [] as $entry)<article><h3>{{ $entry['judul'] ?? 'Aktivitas tim' }}</h3><p>{{ $entry['catatan'] ?? 'Catatan belum tersedia' }}</p><p class="ops-muted">{{ $entry['waktu'] ?? 'Waktu belum tersedia' }}</p></article>@empty<p class="team-empty">Data aktivitas tim belum tersedia.</p>@endforelse</section>
</section>
@endsection
