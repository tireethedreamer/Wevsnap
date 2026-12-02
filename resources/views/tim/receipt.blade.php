<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Perubahan tersimpan</title></head><body>
@if (isset($bookingId))
    <x-tim.operations.decision-receipt :booking-id="$bookingId" :status="$status" :kode-booking="$kodeBooking ?? null" />
@else
    <x-tim.work.receipt :target-id="$targetId" :kind="$kind" :status="$status ?? null" :percentage="$percentage ?? null" :link="$link ?? null" :name="$name ?? null" :role="$role ?? null" :active="$active ?? null" />
@endif
<p><a href="{{ route('tim.dashboard') }}">Kembali ke dashboard</a></p>
</body></html>
