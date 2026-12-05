@props(['name', 'label', 'value' => '', 'type' => 'text', 'required' => true, 'maxlength' => null])
@php($errors = $errors ?? new \Illuminate\Support\ViewErrorBag)
<div class="work-field">
    <label for="team-field-{{ $name }}">{{ $label }}@unless ($required) (opsional)@endunless</label>
    @if ($type === 'textarea')
        <textarea id="team-field-{{ $name }}" name="{{ $name }}" rows="4" aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}" aria-describedby="team-error-{{ $name }}" @if ($maxlength) maxlength="{{ $maxlength }}" @endif @required($required) {{ $attributes }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="team-field-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name, $value) }}" aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}" aria-describedby="team-error-{{ $name }}" @if ($maxlength) maxlength="{{ $maxlength }}" @endif @required($required) {{ $attributes }}>
    @endif
    <p id="team-error-{{ $name }}" class="work-field-error" aria-live="polite">{{ $errors->first($name) }}</p>
</div>
