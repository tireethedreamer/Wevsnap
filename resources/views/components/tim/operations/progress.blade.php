@props(['value' => null, 'label' => 'Progres proyek'])
@if (is_int($value) && $value >= 0 && $value <= 100)
    <div class="ops-progress"><progress max="100" value="{{ $value }}" aria-label="{{ $label }}">{{ $value }}%</progress><strong>{{ $value }}%</strong></div>
@else
    <p class="ops-muted">Progres belum tersedia.</p>
@endif
