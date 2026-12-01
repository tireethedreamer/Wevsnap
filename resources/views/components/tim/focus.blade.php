@props(['items' => [], 'peran'])
<section class="team-focus" id="tim-monitoring" aria-labelledby="team-focus-title"><h2 id="team-focus-title">{{ $peran === 'admin' ? 'Aktivitas Terbaru' : 'Fokus minggu ini' }}</h2>
    @forelse ($items as $item)
        <article><strong>{{ $item['judul'] ?? 'Catatan tim' }}</strong><p>{{ $item['keterangan'] ?? '' }}</p>@if (!empty($item['tanggal']))<p>{{ $item['tanggal'] }}</p>@endif</article>
    @empty<p class="team-empty">{{ $peran === 'admin' ? 'Data aktivitas belum tersedia.' : 'Catatan fokus kerja belum tersedia.' }}</p>@endforelse
</section>
