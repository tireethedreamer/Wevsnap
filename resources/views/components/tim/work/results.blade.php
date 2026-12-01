@props(['items' => []])
@php
    $work = require resource_path('data/team-work.php');
@endphp
<section class="team-panel work-results-list"><h2>Daftar file dan hasil</h2>
    @forelse ($items as $entry)
        @php
            $link = ($work['safe_url'])($entry['tautan_hasil'] ?? null);
            $preview = ($work['safe_url'])($entry['preview_url'] ?? null);
            $image = ($entry['jenis_media'] ?? null) === 'image'; $video = ($entry['jenis_media'] ?? null) === 'video';
        @endphp
        <article class="work-result-card"><h3>{{ $entry['nama'] ?? 'Hasil pekerjaan' }}</h3><p class="ops-muted">{{ $entry['keterangan'] ?? 'Keterangan belum tersedia' }}</p><p class="work-task-status">{{ $work['delivery_statuses'][$entry['status_pengiriman'] ?? ''] ?? 'Status pengiriman belum tersedia' }}</p><p class="ops-muted">{{ $entry['waktu_pencatatan'] ?? 'Waktu pencatatan belum tersedia' }}</p>
            @if ($preview && $image)<div class="work-preview" x-data="{ failed: false }"><img src="{{ $preview }}" alt="Pratinjau {{ $entry['nama'] ?? 'hasil pekerjaan' }}" loading="lazy" x-show="!failed" x-on:error="failed = true"><p x-cloak x-show="failed">Pratinjau belum tersedia.</p></div>
            @elseif ($preview && $video)<video class="work-preview-video" controls preload="none" src="{{ $preview }}" aria-label="Pratinjau {{ $entry['nama'] ?? 'video hasil' }}"></video>
            @else<p class="team-empty">Pratinjau belum tersedia.</p>@endif
            @if ($link)<a href="{{ $link }}" class="team-secondary" target="_blank" rel="noopener noreferrer">Buka hasil eksternal ↗<span class="sr-only"> (tab baru)</span></a>@else<p class="ops-muted">Tautan hasil belum tersedia.</p>@endif
        </article>
    @empty<p class="team-empty" role="status">Data hasil pekerjaan belum tersedia.</p>@endforelse
</section>
