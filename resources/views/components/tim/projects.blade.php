@props(['peran', 'proyek' => [], 'tasks' => []])
@php
    $items = collect($proyek)->filter(fn ($item) => is_array($item) && is_string($item['nama_proyek'] ?? null));
    $labels = ['belum_dimulai' => 'Belum Dimulai', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'];
    $statuses = $items->pluck('status_proyek')->unique()->filter(fn ($value) => isset($labels[$value]));
@endphp
<section class="team-panel team-projects" id="tim-proyek" aria-labelledby="tim-proyek-title">
    <div class="team-panel-heading"><div><h2 id="tim-proyek-title">{{ $peran === 'admin' ? 'Perkembangan Proyek' : 'Ringkasan proyek' }}</h2><p>{{ $peran === 'editor' ? 'Proyek yang ditugaskan kepadamu.' : 'Ringkasan status proyek terbaru.' }}</p></div>
        <div class="team-select-wrap"><label for="team-project-filter" class="sr-only">Filter status proyek</label><select id="team-project-filter" x-model="filter"><option value="">{{ $peran === 'editor' ? 'Semua Tugas' : 'Semua Status' }}</option>@foreach ($statuses as $value)<option value="{{ $value }}">{{ $labels[$value] }}</option>@endforeach</select><picture><source media="(min-width: 1024px)" srcset="{{ asset('images/wevsnap/team/down.svg') }}"><img src="{{ asset('images/wevsnap/team/down-mobile.svg') }}" alt=""></picture></div>
    </div>
    @forelse ($items as $item)
        @php
            $status = $item['status_proyek'] ?? '';
            $percentage = $item['persentase_progres'] ?? null;
            $hasPercentage = is_int($percentage) && $percentage >= 0 && $percentage <= 100;
        @endphp
        <article @class(['team-project-card', 'team-project-done' => $status === 'selesai']) x-show="matches(@js($status))" data-project-status="{{ $status }}">
            <div><h3>{{ $item['nama_proyek'] }}</h3><p>{{ $item['ringkasan'] ?? 'Rincian proyek belum tersedia.' }}</p></div>
            <span class="team-status">{{ $labels[$status] ?? 'Status belum tersedia' }}</span>
            @if ($peran === 'editor')<p class="team-project-deadline">Deadline: {{ $item['deadline'] ?? 'Belum tersedia' }}</p>@endif
            @if ($hasPercentage)<div class="team-project-progress"><label>{{ $percentage }}%<progress max="100" value="{{ $percentage }}" aria-label="Progres {{ $item['nama_proyek'] }}">{{ $percentage }}%</progress></label></div>@endif
        </article>
    @empty
        <p class="team-empty">Data proyek belum tersedia.</p>
    @endforelse
    @if ($peran === 'editor')
        <section class="team-task-list" aria-labelledby="team-task-title"><h3 id="team-task-title">Tugas dan deadline</h3>
            @forelse ($tasks as $task)
                <article><h4>{{ $task['nama_tugas'] ?? 'Tugas' }}</h4><p>Deadline: {{ $task['deadline'] ?? 'Belum tersedia' }}</p><p>{{ ['belum_dikerjakan' => 'Belum dikerjakan', 'dikerjakan' => 'Dikerjakan', 'selesai' => 'Selesai'][$task['status_pekerjaan'] ?? ''] ?? 'Status belum tersedia' }}</p></article>
            @empty<p class="team-empty">Data tugas belum tersedia.</p>@endforelse
        </section>
    @endif
    <a class="team-secondary team-section-link" href="{{ $peran === 'editor' ? '#team-task-title' : '#tim-monitoring' }}">{{ $peran === 'editor' ? 'Lihat tugas saya →' : 'Pantau ringkasan →' }}</a>
</section>
