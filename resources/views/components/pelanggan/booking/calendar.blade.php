@props(['availabilityKnown' => false, 'errors' => new \Illuminate\Support\ViewErrorBag])
<div class="booking-field booking-date" @keydown.escape.stop.prevent="closeCalendar()" @click.outside="calendarOpen = false">
    <label for="tanggal_diminta">Tanggal acara</label>
    <div class="booking-date-control">
        <input type="date" id="tanggal_diminta" name="tanggal_diminta" value="{{ old('tanggal_diminta') }}" min="{{ now('Asia/Jakarta')->toDateString() }}" required x-model="date" @change="dateChanged($event.target.value)"
            aria-describedby="tanggal_diminta-error calendar-note" aria-invalid="{{ $errors->has('tanggal_diminta') ? 'true' : 'false' }}" :aria-invalid="Boolean(errors.tanggal_diminta)">
        <button type="button" x-cloak x-ref="calendarToggle" @click="toggleCalendar()" :aria-expanded="calendarOpen" aria-controls="booking-calendar" aria-label="Buka kalender">
            <img src="{{ asset('images/wevsnap/booking-calendar.svg') }}" alt="" width="16.5" height="16.5">
        </button>
    </div>
    <p id="tanggal_diminta-error" class="booking-error" aria-live="polite" x-text="errors.tanggal_diminta || ''">@error('tanggal_diminta'){{ $message }}@enderror</p>
    <section id="booking-calendar" x-ref="calendar" x-cloak x-show.immediate="calendarOpen" class="booking-calendar" aria-label="Pilih tanggal acara">
        <div class="calendar-heading">
            <button type="button" @click="changeMonth(-1)" aria-label="Bulan sebelumnya">‹</button>
            <h3 x-text="monthLabel" aria-live="polite"></h3>
            <button type="button" @click="changeMonth(1)" aria-label="Bulan berikutnya">›</button>
        </div>
        <p class="calendar-instructions">Gunakan tombol panah untuk berpindah tanggal; Enter untuk memilih.</p>
        <div class="calendar-week" aria-hidden="true">@foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $day)<span>{{ $day }}</span>@endforeach</div>
        <div class="calendar-days">
            <template x-for="day in days" :key="day.key">
                <div class="calendar-day-wrap">
                    <template x-if="day.date">
                        <button type="button" :data-date="day.date" x-text="day.day"
                            :tabindex="day.date === (date || today) || (day.day === 1 && !(date || today).startsWith(`${year}-${String(month + 1).padStart(2, '0')}`)) ? 0 : -1"
                            :aria-label="dateLabel(day.date) + (isUnavailable(day.date) ? ', Tanggal tidak tersedia' : day.date < today ? ', Tanggal telah berlalu' : '')"
                            :aria-disabled="isDisabled(day.date)" :aria-pressed="date === day.date" :aria-current="day.date === today ? 'date' : null"
                            :class="{ 'is-unavailable': isUnavailable(day.date), 'is-past': day.date < today, 'is-today': day.date === today, 'is-selected': date === day.date }"
                            :title="isUnavailable(day.date) ? 'Tanggal tidak tersedia' : ''"
                            @click="selectDate(day.date)" @keydown="moveDay($event, day.date)"></button>
                    </template>
                    <span x-show="day.date && isUnavailable(day.date)" class="calendar-tooltip" role="tooltip">Tanggal tidak tersedia</span>
                </div>
            </template>
        </div>
        <div class="calendar-legend"><span>○ Hari ini</span><span>● Dipilih</span><span class="text-red-700">● Tidak tersedia</span></div>
        <button type="button" class="calendar-close" @click="closeCalendar()">Tutup kalender</button>
    </section>
    <p id="calendar-note" class="booking-help">{{ $availabilityKnown ? 'Ketersediaan hanya indikasi awal. Jadwal final dikonfirmasi Admin.' : 'Data ketersediaan jadwal belum tersedia. Pilih tanggal pengajuan; Admin akan memeriksa jadwal.' }}</p>
</div>
