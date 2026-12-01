@props(['value' => null])
@if ($value === true)
    <p class="ops-conflict" role="status">! Potensi bentrok jadwal · periksa tanggal dan kru</p>
@elseif ($value === false)
    <p class="ops-clear">Tidak ada bentrok menurut data pemeriksaan.</p>
@else
    <p class="ops-muted">Pemeriksaan bentrok belum tersedia.</p>
@endif
