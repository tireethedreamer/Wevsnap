@props(['value' => null, 'demo' => false])
@php
    $price = null;
    if (! $demo && $value !== null && preg_match('/^\d+(?:\.\d{1,2})?$/', (string) $value) && preg_match('/[1-9]/', (string) $value)) {
        [$whole, $fraction] = array_pad(explode('.', (string) $value, 2), 2, '00');
        $fraction = str_pad($fraction, 2, '0');
        $price = 'Rp'.preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole).($fraction === '00' ? '' : ','.$fraction);
    }
@endphp
<span>{{ $price ?? 'Harga belum dikonfirmasi' }}</span>
