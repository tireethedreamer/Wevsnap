@props(['name' => '', 'url' => null])
@php
    $adapter = require resource_path('data/team-work.php');
    $photo = ($adapter['safe_url'])($url);
@endphp
<div class="work-avatar" x-data="{ missing: false }">
    @if ($photo)<img src="{{ $photo }}" alt="Foto {{ $name }}" x-show="!missing" x-on:error="missing = true" loading="lazy"><span x-cloak x-show="missing">Foto belum tersedia</span>
    @else<span>Foto belum tersedia</span>@endif
</div>
