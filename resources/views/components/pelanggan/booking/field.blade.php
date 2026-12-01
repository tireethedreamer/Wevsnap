@props(['name', 'label', 'placeholder' => '', 'type' => 'text', 'required' => true, 'maxlength' => 255, 'errors' => new \Illuminate\Support\ViewErrorBag])
<div class="booking-field">
    <label for="{{ $name }}">{{ $label }}@unless ($required) <span class="font-normal">(opsional)</span>@endunless</label>
    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" maxlength="{{ $maxlength }}" rows="2" placeholder="{{ $placeholder }}" @required($required)
            aria-describedby="{{ $name }}-error" aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}" :aria-invalid="Boolean(errors.{{ $name }})">{{ old($name) }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name) }}" placeholder="{{ $placeholder }}" maxlength="{{ $maxlength }}" @required($required) {{ $attributes }}
            aria-describedby="{{ $name }}-error" aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}" :aria-invalid="Boolean(errors.{{ $name }})">
    @endif
    <p id="{{ $name }}-error" class="booking-error" aria-live="polite" x-text="errors.{{ $name }} || ''">@error($name){{ $message }}@enderror</p>
</div>
