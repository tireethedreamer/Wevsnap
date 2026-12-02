@props(['bookingId' => null, 'status' => null, 'kodeBooking' => null])
{{-- Render only AFTER the future backend has persisted an authorized decision. --}}
@if ($bookingId !== null && in_array($status, ['disetujui', 'ditolak'], true))
<div data-ops-decision data-booking-id="{{ $bookingId }}" data-status-booking="{{ $status }}" data-kode-booking="{{ $kodeBooking }}">Keputusan booking dikonfirmasi oleh server.</div>
@endif
