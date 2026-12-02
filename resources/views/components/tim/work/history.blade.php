@props(['entries' => [], 'title' => 'Riwayat progres', 'empty' => 'Riwayat progres belum tersedia.'])
@php
    $labels = (require resource_path('data/team-work.php'))['task_statuses'];
@endphp
<section class="team-panel ops-history work-history"><h2>{{ $title }}</h2>
    @forelse ($entries as $entry)
        <article>@if (isset($entry['status_baru']) || isset($entry['status_label']))<h3>{{ $labels[$entry['status_baru'] ?? ''] ?? $entry['status_label'] ?? 'Status belum tersedia' }}</h3>@endif<p>{{ $entry['catatan'] ?? 'Catatan belum tersedia' }}</p><p class="ops-muted">{{ $entry['waktu_pembaruan'] ?? 'Waktu belum tersedia' }}</p>@if (!empty($entry['editor']))<p class="ops-muted">{{ $entry['editor'] }}</p>@endif</article>
    @empty<p class="team-empty">{{ $empty }}</p>@endforelse
</section>
