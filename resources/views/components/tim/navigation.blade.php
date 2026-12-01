@props(['peran', 'routes' => []])
@php
    $ui = require resource_path('data/team.php');
@endphp
<nav class="team-navigation" aria-label="Navigasi Portal Tim">
    @foreach ($ui['order'][$peran] ?? [] as $key)
        @php
            [$label, $icon] = $ui['navigation'][$key];
            $target = app('router')->getRoutes()->getByName($routes[$key] ?? '');
            $ready = $target && in_array('GET', $target->methods(), true) && count($target->parameterNames()) === 0;
        @endphp
        @if ($key === 'dashboard' || $ready)
            <a href="{{ $ready ? route($target->getName()) : '#tim-ringkasan' }}" @if ($key === 'dashboard') aria-current="page" @endif @click="if (menuOpen) closeMenu()">
                <span class="team-nav-icon"><img src="{{ asset('images/wevsnap/team/'.$icon.'.svg') }}" alt=""></span>{{ $label }}
            </a>
        @else
            <span class="team-nav-unavailable" aria-disabled="true" title="Fitur belum tersedia"><span class="team-nav-icon"><img src="{{ asset('images/wevsnap/team/'.$icon.'.svg') }}" alt=""></span>{{ $label }}<span class="sr-only"> — belum tersedia</span></span>
        @endif
    @endforeach
</nav>
