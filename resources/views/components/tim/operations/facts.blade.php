@props(['items' => []])
<dl class="ops-facts">@foreach ($items as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ is_scalar($value) && (string) $value !== '' ? $value : 'Belum tersedia' }}</dd></div>@endforeach</dl>
