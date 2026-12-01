@props(['targetId' => null, 'kind' => null, 'status' => null, 'percentage' => null, 'link' => null, 'name' => null, 'role' => null, 'active' => null])
{{-- Only the future authorized backend may render this after successful persistence. --}}
@if ($targetId !== null && in_array($kind, ['progress', 'handoff', 'crew'], true))
<div data-work-result data-target-id="{{ $targetId }}" data-kind="{{ $kind }}" data-status-pekerjaan="{{ $status }}" data-percentage="{{ $percentage }}" data-tautan-hasil="{{ $link }}" data-name="{{ $name }}" data-role="{{ $role }}" data-active="{{ $active }}">Penyimpanan dikonfirmasi oleh server.</div>
@endif
