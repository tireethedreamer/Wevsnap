@props(['routeName' => null])
@php
    $target = app('router')->getRoutes()->getByName($routeName ?? '');
    $ready = $target && in_array('POST', $target->methods(), true) && count($target->parameterNames()) === 0;
@endphp
@if ($ready)
    <form action="{{ route($target->getName()) }}" method="POST" @submit="loggingOut = true">
        @csrf
        <button type="submit" class="team-logout" :disabled="loggingOut" x-text="loggingOut ? 'Keluar…' : '← Keluar'">← Keluar</button>
    </form>
@else
    <button type="button" class="team-logout" @click="notice = 'Layanan keluar belum tersedia. Sesi belum diakhiri.'">← Keluar</button>
@endif
