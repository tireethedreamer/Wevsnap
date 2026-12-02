@props(['peran', 'routes' => [], 'active' => 'dashboard'])
@php
    $ui = require resource_path('data/team.php');
@endphp
<nav class="team-navigation" aria-label="Navigasi Portal Tim">
    @foreach ($ui['order'][$peran] ?? [] as $key)
        @php
            [$label, $icon] = $ui['navigation'][$key];
            $activeIcon = ['inbox' => 'nav-booking-active', 'monitoring' => 'nav-monitoring-active', 'calendar' => 'nav-calendar-active'][$key] ?? null;
            $iconPath = $key === $active && $activeIcon ? 'operations/'.$activeIcon : $icon;
            $workIcons = ['crew' => 'crew-active', 'assignments' => 'crew-active', 'tasks' => 'tasks-active', 'brief' => 'brief-active', 'editing' => 'editing-active', 'upload' => 'upload-active'];
            if ($key === $active && isset($workIcons[$key])) $iconPath = 'work/'.$workIcons[$key];
            $target = app('router')->getRoutes()->getByName($routes[$key] ?? '');
            $ready = $target && in_array('GET', $target->methods(), true) && count($target->parameterNames()) === 0;
        @endphp
        @if ($key === $active || $ready)
            <a href="{{ $ready ? route($target->getName()) : ($active === 'dashboard' ? '#tim-ringkasan' : '#konten-tim') }}" @if ($key === $active) aria-current="page" @endif @click="if (menuOpen) closeMenu()">
                <span class="team-nav-icon"><img src="{{ asset('images/wevsnap/team/'.$iconPath.'.svg') }}" alt=""></span>{{ $label }}
            </a>
        @else
            <span class="team-nav-unavailable" aria-disabled="true" title="Fitur belum tersedia"><span class="team-nav-icon"><img src="{{ asset('images/wevsnap/team/'.$icon.'.svg') }}" alt=""></span>{{ $label }}<span class="sr-only"> — belum tersedia</span></span>
        @endif
    @endforeach
</nav>
