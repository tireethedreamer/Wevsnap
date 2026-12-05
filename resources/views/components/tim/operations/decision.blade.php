@props(['booking', 'contract' => [], 'errors' => new \Illuminate\Support\ViewErrorBag, 'calendarUrl' => null])
@php
    $ops = require resource_path('data/team-operations.php');
    $status = $booking['status_booking'] ?? '';
    $config = ['bookingId' => $booking['id'] ?? null, 'conflict' => $booking['bentrok'] ?? null,
        'acceptUrl' => ($ops['url'])($contract['accept_route'] ?? null, $contract['parameters'] ?? [], 'POST'),
        'rejectUrl' => ($ops['url'])($contract['reject_route'] ?? null, $contract['parameters'] ?? [], 'POST'),
        'oldReason' => old('alasan_penolakan', ''), 'reasonError' => $errors->first('alasan_penolakan')];
@endphp
<section class="ops-decision" x-data="opsDecision(@js($config))" aria-labelledby="ops-decision-title">
    <h2 id="ops-decision-title">Keputusan Booking</h2><p class="ops-muted">Urutan pemeriksaan</p>
    <ol><li>Cek tanggal dan kru</li><li>Pastikan paket dan kontak</li><li>Konfirmasi manual dengan pelanggan</li></ol>
    <p class="ops-status" data-booking-status="{{ $status }}" x-text="confirmedStatus ? (confirmedStatus === 'disetujui' ? 'Disetujui' : 'Ditolak') : @js($ops['booking_statuses'][$status] ?? 'Status belum tersedia')">{{ $ops['booking_statuses'][$status] ?? 'Status belum tersedia' }}</p>
    @if ($status === 'menunggu_konfirmasi')
        <button type="button" class="team-primary" @click="open('accept')" :disabled="confirmed || sending">Tinjau & Terima →</button>
        <button type="button" class="team-secondary ops-reject" @click="open('reject')" :disabled="confirmed || sending">Tolak Permintaan</button>
    @else<p class="ops-muted">Keputusan baru hanya untuk permintaan yang masih menunggu konfirmasi.</p>@endif
    <p class="ops-muted">WhatsApp ditangani manual oleh Admin. Tidak ada pesan otomatis.</p>
    <dialog class="ops-dialog" x-ref="dialog" aria-labelledby="ops-dialog-title" aria-describedby="ops-dialog-message" @cancel="if (sending) $event.preventDefault()" @click="if ($event.target === $el) close()">
        <div class="ops-dialog-content">
            <div class="ops-dialog-icon" x-show="confirmed || action === 'conflict' || action === 'reject' || error" :class="{ 'ops-dialog-success': confirmedStatus === 'disetujui' }"><img x-show="confirmedStatus !== 'disetujui'" src="{{ asset('images/wevsnap/team/operations/conflict.svg') }}" alt=""><img x-cloak x-show="confirmedStatus === 'disetujui'" src="{{ asset('images/wevsnap/team/operations/confirmed.svg') }}" alt=""></div>
            <h2 id="ops-dialog-title" x-text="title"></h2><p id="ops-dialog-message" role="status" x-text="message"></p>
            <p x-cloak x-show="confirmedStatus === 'disetujui' && bookingCode">Kode booking: <strong x-text="bookingCode"></strong>. Buka detail terbaru untuk menyalin dan mengirimkannya secara manual.</p>
            <form x-ref="form" @submit.prevent="send()" :aria-busy="sending">
                @csrf
                @if (!empty($contract['accept_route']))
                    <div class="work-field" x-show="action === 'accept' && !confirmed"><label for="decision-date">Tanggal final</label><input id="decision-date" name="tanggal_final" type="date" min="{{ now('Asia/Jakarta')->toDateString() }}" value="{{ old('tanggal_final', $booking['tanggal_tinjauan'] ?? $booking['tanggal_diminta'] ?? '') }}"></div>
                    <div class="work-field" x-show="action === 'accept' && !confirmed"><label for="decision-start">Waktu mulai (WIB)</label><input id="decision-start" name="waktu_mulai" type="time" value="{{ old('waktu_mulai') }}"></div>
                    <div class="work-field" x-show="action === 'accept' && !confirmed"><label for="decision-end">Waktu selesai (WIB)</label><input id="decision-end" name="waktu_selesai" type="time" value="{{ old('waktu_selesai') }}"></div>
                @endif
                <label class="ops-manual-check" x-show="action === 'accept' && !confirmed"><input name="konfirmasi_manual" value="1" type="checkbox" x-model="manualConfirmed" :disabled="sending">Saya sudah memeriksa jadwal/kru dan mengonfirmasi secara manual melalui WhatsApp.</label>
                <div x-show="action === 'reject' && !confirmed"><label for="ops-reason">Alasan penolakan</label><textarea id="ops-reason" x-ref="reason" name="alasan_penolakan" maxlength="1000" rows="3" x-model="reason" :disabled="sending" :aria-invalid="Boolean(fieldError)" aria-describedby="ops-reason-error">{{ old('alasan_penolakan') }}</textarea></div>
                <p id="ops-reason-error" class="team-field-error" aria-live="polite" x-text="fieldError">{{ $errors->first('alasan_penolakan') }}</p>
                <button type="submit" class="team-primary" x-show="['accept', 'reject'].includes(action) && !confirmed" :disabled="sending" x-text="sending ? 'Mengirim…' : 'Kirim keputusan ke server'"></button>
            </form>
            @if ($calendarUrl)<a href="{{ $calendarUrl }}" class="team-primary" x-show="action === 'conflict'">Periksa Jadwal →</a>@endif
            <button type="button" class="team-secondary" @click="close()" :disabled="sending" autofocus>Tutup</button>
            <button type="button" class="team-primary" x-cloak x-show="confirmed" @click="location.reload()">Lihat data terbaru →</button>
        </div>
    </dialog>
</section>
