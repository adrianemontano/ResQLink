@props(['label', 'name', 'type' => 'text', 'options' => [], 'placeholder' => null, 'value' => null])

@php
    $required = $attributes->has('required');
    $disabled = $attributes->has('disabled');
    $dropdownOptions = collect($options)->mapWithKeys(fn ($option) => [$option => $option])->all();
    $fieldId = $type === 'select' ? $name.'-dropdown-trigger' : $name;
@endphp

<div class="volunteer-field {{ $type === 'textarea' ? 'volunteer-field-full' : '' }}">
    <label for="{{ $fieldId }}">
        {{ $label }}@if ($required) <span class="required-asterisk" aria-hidden="true">*</span>@endif
    </label>

    @if ($type === 'select')
        <x-dropdown
            :id="$name.'-dropdown'"
            :name="$name"
            :options="$dropdownOptions"
            :value="old($name, $value)"
            :placeholder="$placeholder ?? 'Select category'"
            :required="$required"
            :disabled="$disabled"
        />
    @elseif ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="4" placeholder="{{ $placeholder }}">{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" placeholder="{{ $placeholder }}" {{ $attributes }}>
    @endif

    @error($name)
        <small>{{ $message }}</small>
    @enderror
</div>
