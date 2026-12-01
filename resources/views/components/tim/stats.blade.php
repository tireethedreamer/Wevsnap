@props(['peran', 'stats' => []])
@php
    $definitions = (require resource_path('data/team.php'))['metrics'][$peran] ?? [];
@endphp
<dl class="team-stats" aria-label="Ringkasan dashboard">
    @foreach ($definitions as $key => $label)
        @php
            $value = $stats[$key] ?? null;
            $known = is_int($value) && $value >= 0;
            $money = $key === 'nilai_paket' && is_string($value) && preg_match('/^\d{1,10}(\.\d{1,2})?$/', $value);
        @endphp
        <div class="team-stat" data-stat="{{ $key }}">
            <dt>{{ $label }}</dt>
            <dd>{{ $known ? $value : ($money ? 'Rp'.number_format((float) $value, 0, ',', '.') : '—') }}</dd>
            <p>{{ $known || $money ? ($money ? 'Estimasi, bukan pemasukan terverifikasi' : 'Data dari sistem') : 'Data belum tersedia' }}</p>
            @if ($key === 'booking_baru' && $known && $value > 0)
                <picture class="team-new-booking"><source media="(min-width: 1024px)" srcset="{{ asset('images/wevsnap/team/new-booking.svg') }}"><img src="{{ asset('images/wevsnap/team/new-booking-mobile.svg') }}" alt="Ada booking baru"></picture>
            @endif
        </div>
    @endforeach
</dl>
