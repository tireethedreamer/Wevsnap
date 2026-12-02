@props(['id', 'model' => 'stage', 'includeProjectStatuses' => false])
@php
    $labels = (require resource_path('data/team-operations.php'))['stages'];
    if ($includeProjectStatuses) $labels += ['belum_dimulai' => 'Belum Dimulai', 'berjalan' => 'Berjalan'];
@endphp
<div class="ops-filter"><label class="sr-only" for="{{ $id }}">Filter status</label><select id="{{ $id }}" x-model="{{ $model }}"><option value="">Semua Status</option>@foreach ($labels as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select><picture><source media="(min-width: 1024px)" srcset="{{ asset('images/wevsnap/team/operations/filter-desktop.svg') }}"><img src="{{ asset('images/wevsnap/team/operations/filter-mobile.svg') }}" alt=""></picture></div>
