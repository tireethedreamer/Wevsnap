@props(['peran', 'stats' => [], 'proyek' => [], 'tasks' => [], 'fokus' => [], 'events' => []])
<section id="tim-ringkasan" tabindex="-1">
    <h1>Dashboard {{ ucfirst($peran) }}</h1>
    <p class="team-dashboard-intro">{{ match ($peran) { 'owner' => 'Ringkasan booking dan progres tim.', 'admin' => 'Kelola permintaan booking, jadwal, dan penugasan kru.', default => 'Fokus pada tugas produksi, deadline, dan hasil pengiriman.' } }}</p>
    <x-tim.stats :peran="$peran" :stats="$stats" />
    <div class="team-dashboard-grid"><x-tim.projects :peran="$peran" :proyek="$proyek" :tasks="$tasks" /><div class="team-dashboard-aside"><x-tim.focus :items="$fokus" :peran="$peran" />
        @if ($peran === 'admin')<x-tim.calendar :events="$events" />@endif
        @if ($peran === 'owner')
            <section class="team-panel team-distribution"><h2>Tahap proyek</h2><p>Status proyek pada daftar ini.</p>
                @if (count($proyek) > 0)
                    @foreach (['belum_dimulai' => 'Belum Dimulai', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'] as $status => $label)<p>{{ $label }} <strong>{{ collect($proyek)->where('status_proyek', $status)->count() }}</strong></p>@endforeach
                @else<p class="team-empty">Data monitoring belum tersedia.</p>@endif
            </section>
        @endif
    </div></div>
</section>
