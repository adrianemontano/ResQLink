@props([
    'id' => 'password',
    'name' => 'password',
    'label' => 'Password',
    'placeholder' => 'Enter password',
    'autocomplete' => 'new-password',
    'required' => true,
    'minlength' => 8,
])

<div class="rq-field">
    <label for="{{ $id }}">
        {{ $label }}
        @if ($required)<span class="required-asterisk" aria-hidden="true">*</span>@endif
    </label>
    <div class="rq-input-box">
        <span class="rq-input-icon"><x-field-icon name="lock" /></span>
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="password"
            placeholder="{{ $placeholder }}"
            autocomplete="{{ $autocomplete }}"
            @if ($minlength) minlength="{{ $minlength }}" @endif
            @if ($required) required @endif
            @error($name) aria-invalid="true" @enderror
        >
        <button
            type="button"
            class="rq-password-toggle"
            data-password-toggle
            aria-label="Show password"
            aria-pressed="false"
        >
            <x-field-icon name="eye" />
        </button>
    </div>
    @error($name)
        <div class="error-text">{{ $message }}</div>
    @enderror
</div>
