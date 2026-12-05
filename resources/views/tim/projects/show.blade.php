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
        @isset($projectModel)
            <a href="{{ route('tim.projects.edit', $projectModel) }}" class="team-secondary">Ubah proyek & brief</a>
            <section class="team-panel team-operation-form"><h2>Penugasan kru</h2>
                @forelse ($assignments as $assignment)
                    <article class="work-entry"><h3>{{ $assignment->nama_tugas }}</h3><p>{{ $assignment->pengguna->name }} · {{ $assignment->deadline->format('Y-m-d H:i') }} WIB</p><p>Tahap pelanggan: {{ $assignment->tahap_publik?->label() ?? 'Belum dikategorikan' }}</p><p>{{ $assignment->status_pekerjaan }} · {{ $assignment->persentase_progres }}%</p></article>
                @empty<p class="team-empty">Belum ada penugasan.</p>@endforelse
            </section>
            @if ($projectModel->status_proyek !== 'selesai')
                <form action="{{ route('tim.assignments.store', $projectModel) }}" method="POST" class="team-panel team-operation-form">
                    @csrf
                    <h2>Tambahkan penugasan</h2>
                    <div class="work-field"><label for="assignment-editor">Videografer / Editor aktif</label><select id="assignment-editor" name="pengguna_id" required><option value="">Pilih anggota</option>@foreach ($editors as $editor)<option value="{{ $editor->id }}" @selected((string) old('pengguna_id') === (string) $editor->id)>{{ $editor->name }}</option>@endforeach</select></div>
                    <div class="work-field"><label for="assignment-stage">Tahap yang diperbarui pelanggan</label><select id="assignment-stage" name="tahap_publik" required aria-invalid="{{ $errors->has('tahap_publik') ? 'true' : 'false' }}" aria-describedby="assignment-stage-error"><option value="">Pilih tahap</option>@foreach (\App\Enums\TahapProgresPublik::cases() as $stage)<option value="{{ $stage->value }}" @selected(old('tahap_publik') === $stage->value)>{{ $stage->label() }}</option>@endforeach</select><p id="assignment-stage-error" class="work-field-error" aria-live="polite">{{ $errors->first('tahap_publik') }}</p></div>
                    <x-tim.field name="nama_tugas" label="Nama tugas" maxlength="255" />
                    <x-tim.field name="deskripsi" label="Deskripsi tugas" type="textarea" maxlength="5000" :required="false" />
                    <x-tim.field name="deadline" label="Deadline (WIB)" type="datetime-local" />
                    <x-tim.field name="checklist" label="Checklist (satu uraian per baris, maksimal 30)" type="textarea" maxlength="5000" :required="false" />
                    <button class="team-primary" @disabled($editors->isEmpty())>Simpan penugasan</button>
                </form>
            @endif
            <section class="team-panel team-operation-form"><h2>Hasil & pengiriman manual</h2>
                @forelse ($hasilPekerjaan as $hasil)
                    <article class="work-entry"><p>{{ $hasil->penugasan->nama_tugas }} · {{ $hasil->status_pengiriman === 'terkirim' ? 'Terkirim' : 'Siap dikirim' }}</p>
                        <a href="{{ $hasil->tautan_hasil }}" class="team-secondary" target="_blank" rel="noopener noreferrer">Buka hasil eksternal ↗</a>
                        @if ($hasil->status_pengiriman === 'siap_dikirim')
                            <form action="{{ route('tim.results.deliver', $hasil) }}" method="POST">@csrf<label class="ops-manual-check"><input type="checkbox" name="konfirmasi_manual" value="1" required>Saya sudah memeriksa hasil dan mengirimkan tautannya kepada pelanggan secara manual.</label><button class="team-primary">Catat sebagai terkirim</button></form>
                        @endif
                    </article>
                @empty<p class="team-empty">Belum ada tautan hasil dari Editor.</p>@endforelse
            </section>
        @endisset
    @else<p class="team-empty ops-empty" role="status">Detail proyek belum tersedia.</p>@endif
</div>
@endsection
