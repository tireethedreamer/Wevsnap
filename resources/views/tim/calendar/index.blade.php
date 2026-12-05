@extends('layouts.tim')
@php
    $dashboardPeran = in_array(auth()->user()?->role, ['owner', 'admin'], true) ? auth()->user()->role : 'admin';
    $teamActive = 'calendar';
    $ops = require resource_path('data/team-operations.php');
    $teamBackUrl = ($ops['url'])($teamRoutes['dashboard'] ?? null) ?? route('beranda');
    $events = collect($jadwal ?? [])->map(fn ($event) => ['tanggal_final' => $event['tanggal_final'] ?? null, 'judul' => $event['judul'] ?? null, 'tahap' => $event['tahap'] ?? null, 'bentrok' => $event['bentrok'] ?? null, 'keterangan' => $event['keterangan'] ?? null, 'riwayat' => collect($event['riwayat'] ?? [])->map(fn ($entry) => ['catatan' => $entry['catatan'] ?? null, 'waktu_pembaruan' => $entry['waktu_pembaruan'] ?? null])->values()->all()])->values()->all();
    $calendarConfig = ['today' => now('Asia/Jakarta')->toDateString(), 'events' => $events];
@endphp
@section('title', 'Kalender Booking & Tim — Wevsnap')
@section('content')
<section class="ops-page" x-data="opsCalendar(@js($calendarConfig))"><h1>Kalender Booking & Tim</h1><p class="team-dashboard-intro">Lihat agenda bulanan dan penugasan kru.</p><div class="ops-calendar-toolbar"><x-tim.operations.filter id="ops-calendar-filter" /></div>
    <div class="ops-calendar-layout"><div class="team-panel ops-calendar-panel">
        <div class="ops-calendar-heading"><button type="button" @click="changeMonth(-1)" aria-label="Bulan sebelumnya">‹</button><h2 x-text="label" aria-live="polite"></h2><button type="button" @click="changeMonth(1)" aria-label="Bulan berikutnya">›</button></div>
        <div class="ops-calendar-days ops-week" aria-hidden="true">@foreach (['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'] as $day)<span>{{ $day }}</span>@endforeach</div>
        <div class="ops-calendar-days" x-ref="days"><template x-for="day in days" :key="day.key"><div class="ops-calendar-cell"><template x-if="day.date"><button type="button" :data-date="day.date" :class="{ 'ops-has-booking': hasEvents(day.date), 'ops-day-conflict': getEvents(day.date).some(event => event.bentrok === true), 'ops-day-selected': selected === day.date }" :aria-label="day.date + (hasEvents(day.date) ? ', ada booking' : '')" :aria-current="day.date === @js($calendarConfig['today']) ? 'date' : null" :aria-pressed="selected === day.date" @click="pick(day.date)" @keydown="moveDay($event, day.date)"><span x-text="day.day"></span><span class="ops-calendar-dot" x-show="hasEvents(day.date)" aria-hidden="true">●</span><span class="ops-calendar-label" x-text="getEvents(day.date)[0]?.judul || ''"></span></button></template></div></template></div>
        <p class="ops-muted">Tanda menunjukkan booking tercatat. Bentrok ditampilkan berdasarkan hasil pemeriksaan jadwal.</p>
    </div><section class="team-panel ops-agenda" aria-labelledby="ops-agenda-title"><h2 id="ops-agenda-title" x-text="selected ? 'Agenda ' + selected : 'Agenda ' + label"></h2>
        <template x-for="(event, index) in visibleEvents" :key="index"><article><p class="ops-muted" x-text="event.tanggal_final"></p><h3 x-text="event.judul || 'Judul belum tersedia'"></h3><p class="ops-status" x-text="({menunggu_dp:'Menunggu DP',editing:'Editing',belum_dimulai:'Belum Dimulai',berjalan:'Berjalan',selesai:'Selesai'})[event.tahap] || 'Jadwal terkonfirmasi'"></p><p x-show="event.bentrok === true" class="ops-conflict">! Bentrok jadwal tercatat</p><p x-text="event.keterangan || ''"></p><ul><template x-for="(entry, historyIndex) in event.riwayat" :key="historyIndex"><li><span x-text="entry.catatan || 'Catatan belum tersedia'"></span><span class="ops-muted" x-text="entry.waktu_pembaruan || 'Waktu belum tersedia'"></span></li></template></ul></article></template>
        <p class="team-empty" role="status" x-show="visibleEvents.length === 0">{{ empty($events) ? 'Data jadwal belum tersedia.' : 'Tidak ada booking tercatat untuk tanggal atau filter ini.' }}</p>
    </section></div>
</section>
@endsection
