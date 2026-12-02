@props(['booking', 'tahapan' => []])
@php
    // Use already-loaded data only: this presentation component never queries relations.
    $status = \App\Enums\StatusBooking::tryFrom((string) ($booking->getAttributes()['status_booking'] ?? ''));
    $paket = $booking->relationLoaded('paket') ? $booking->getRelation('paket')?->nama_paket : null;
@endphp
<section class="customer-progress-summary" data-booking-summary aria-labelledby="judul-informasi-booking">
    <div class="customer-progress-summary-heading">
        <h2 id="judul-informasi-booking">Informasi booking</h2>
        <span @class(['customer-progress-badge', 'customer-progress-approved' => $status === \App\Enums\StatusBooking::Disetujui, 'customer-progress-rejected' => $status === \App\Enums\StatusBooking::Ditolak])>{{ $status?->label() ?? 'Status belum tersedia' }}</span>
    </div>
    <dl class="customer-progress-facts">
        <div><dt>Paket</dt><dd>{{ $paket ?: 'Data paket belum tersedia' }}</dd></div>
        <div><dt>Tanggal acara yang diajukan</dt><dd>{{ $booking->tanggal_diminta?->locale('id')->translatedFormat('j F Y') ?? 'Tanggal belum tersedia' }}</dd></div>
    </dl>
    @if ($status === \App\Enums\StatusBooking::MenungguKonfirmasi)
        <p class="customer-progress-help">Permintaan masih menunggu konfirmasi Admin. Jadwal belum final.</p>
    @endif
</section>
<section class="customer-progress-stages" aria-labelledby="judul-tahapan-pengerjaan">
    <h2 id="judul-tahapan-pengerjaan">Tahapan pengerjaan</h2>
    <p>Informasi tiap tahap diperbarui oleh tim Wevsnap.</p>
    <x-pelanggan.progress.timeline :tahapan="$tahapan" />
</section>
