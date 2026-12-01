@props(['events' => []])
@php
    $calendarEvents = collect($events)->map(fn ($event) => ['tanggal_final' => data_get($event, 'tanggal_final'), 'judul' => data_get($event, 'judul')])->values()->all();
    $calendarConfig = ['today' => now('Asia/Jakarta')->toDateString(), 'events' => $calendarEvents];
@endphp
<section class="team-panel team-calendar" x-data="teamCalendar(@js($calendarConfig))" aria-labelledby="team-calendar-title">
    <h2 id="team-calendar-title">Kalender tim</h2>
    <div class="team-calendar-heading"><button type="button" @click="changeMonth(-1)" aria-label="Bulan sebelumnya">‹</button><p x-text="label" aria-live="polite"></p><button type="button" @click="changeMonth(1)" aria-label="Bulan berikutnya">›</button></div>
    <div class="team-calendar-grid team-calendar-week" aria-hidden="true">@foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $day)<span>{{ $day }}</span>@endforeach</div>
    <div class="team-calendar-grid"><template x-for="day in days" :key="day.key"><div><template x-if="day.date"><button type="button" x-text="day.day" :class="{ 'team-calendar-event': hasEvents(day.date), 'team-calendar-selected': selected === day.date }" :aria-label="day.date + (hasEvents(day.date) ? ', ada jadwal tim' : '')" :aria-pressed="selected === day.date" :aria-current="day.date === @js($calendarConfig['today']) ? 'date' : null" @click="selected = selected === day.date ? '' : day.date"></button></template></div></template></div>
    @if (empty($calendarEvents))<p class="team-empty">Data jadwal belum tersedia. Kalender ini tidak menunjukkan ketersediaan booking.</p>@endif
    <ul class="team-calendar-events"><template x-for="(event, index) in visibleEvents" :key="index"><li><strong x-text="event.judul || 'Jadwal tim'"></strong><span x-text="event.tanggal_final"></span></li></template></ul>
    @if (!empty($calendarEvents))<p class="team-empty" x-cloak x-show="visibleEvents.length === 0">Tidak ada jadwal pada pilihan ini.</p>@endif
</section>
