@props(['pakets' => [], 'presentation' => 'home'])
@php
    $packageOrder = ['Sapphire Moment' => 0, 'Emerald Moment' => 1, 'Diamond Moment' => 2];
    $visiblePackages = collect($pakets)->where('aktif', true)->sortBy(fn ($paket) => $packageOrder[$paket->nama_paket] ?? 3);
@endphp
@if ($visiblePackages->isEmpty())
    <p class="package-empty" role="status">Informasi paket belum tersedia. Silakan periksa kembali nanti.</p>
@else
    <div class="package-grid">
        @foreach ($visiblePackages as $paket)
            <x-pelanggan.package-card :paket="$paket" :presentation="$presentation" />
        @endforeach
    </div>
@endif
