@props(['code' => null, 'whatsapp' => null])
<section class="team-panel team-operation-form" aria-labelledby="booking-code-title" x-data="{ copied: false, copyError: false }">
    <h2 id="booking-code-title">Kode Booking</h2>
    @if ($code)
        <div class="work-field"><label for="admin-booking-code">Kode untuk pelanggan</label><input id="admin-booking-code" x-ref="code" value="{{ $code }}" readonly autocomplete="off" @focus="$el.select()"></div>
        <button type="button" class="team-secondary" @click="(async () => { try { await navigator.clipboard.writeText($refs.code.value); copied = true; copyError = false; } catch { $refs.code.focus(); $refs.code.select(); copyError = true; } })()">Salin kode booking</button>
        <p class="ops-muted" role="status" x-show="copied" x-cloak>Kode booking disalin.</p><p class="ops-muted" role="status" x-show="copyError" x-cloak>Pilih kode lalu salin secara manual.</p>
        <p class="ops-muted">Berikan kode ini kepada pelanggan melalui chat WhatsApp secara manual.</p>
        @php($number = \App\Support\Whatsapp::normalize($whatsapp))
        @if ($number)<a class="team-primary" href="https://wa.me/{{ $number }}?text={{ rawurlencode('Halo, pengajuan booking Anda di Wevsnap telah disetujui. Kode booking: '.$code) }}" target="_blank" rel="noopener noreferrer">Buka WhatsApp pelanggan ↗</a>@endif
    @else
        <p class="ops-muted">Kode booking tersedia setelah pengajuan diterima Admin/Owner.</p>
    @endif
</section>
