@props([
    'name',
    'options' => [],
    'value' => '',
    'placeholder' => 'Select an option',
    'disabled' => false,
    'searchable' => false,
    'required' => false,
    'disabledOptions' => [],
])

@php
    $disabledOptions = array_map('strval', $disabledOptions);
    $selectedLabel = collect($options)->first(
        fn ($label, $optionValue) => (string) $optionValue === (string) $value
    );
    $displayValue = $selectedLabel ?? $value;
    $dropdownId = $attributes->get('id', $name.'-dropdown');
@endphp

<div
    id="{{ $dropdownId }}"
    class="dispatcher-dropdown{{ $searchable ? ' is-searchable' : '' }}"
    data-dispatcher-dropdown
    data-searchable="{{ $searchable ? 'true' : 'false' }}"
    data-required="{{ $required ? 'true' : 'false' }}"
    data-placeholder="{{ $placeholder }}"
>
    <input
        type="hidden"
        class="dispatcher-dropdown-value"
        name="{{ $name }}"
        value="{{ $value }}"
        data-dropdown-value
        {{ $attributes->only('form') }}
        @disabled($disabled)
    >

    <div class="dispatcher-dropdown-trigger-wrap">
        @if ($searchable)
            <input
                type="search"
                class="dispatcher-dropdown-trigger"
                value="{{ $displayValue }}"
                placeholder="{{ $placeholder }}"
                id="{{ $dropdownId }}-trigger"
                role="combobox"
                aria-haspopup="listbox"
                aria-expanded="false"
                aria-controls="{{ $dropdownId }}-options"
                @if ($required) aria-required="true" @endif
                autocomplete="off"
                data-dropdown-trigger
                @disabled($disabled)
            >
        @else
            <button
                type="button"
                class="dispatcher-dropdown-trigger"
                id="{{ $dropdownId }}-trigger"
                role="combobox"
                aria-haspopup="listbox"
                aria-expanded="false"
                aria-controls="{{ $dropdownId }}-options"
                @if ($required) aria-required="true" @endif
                data-dropdown-trigger
                @disabled($disabled)
            >
                <span data-dropdown-label>{{ $selectedLabel ?? $placeholder }}</span>
            </button>
        @endif
        <span class="dispatcher-dropdown-arrow" aria-hidden="true"></span>
    </div>

    <div
        id="{{ $dropdownId }}-options"
        class="dispatcher-dropdown-menu"
        role="listbox"
        aria-label="{{ $placeholder }}"
        hidden
    >
        @foreach ($options as $optionValue => $optionLabel)
            @php($optionDisabled = in_array((string) $optionValue, $disabledOptions, true))
            <button
                type="button"
                class="dispatcher-dropdown-option"
                role="option"
                aria-selected="{{ (string) $optionValue === (string) $value ? 'true' : 'false' }}"
                aria-disabled="{{ $optionDisabled ? 'true' : 'false' }}"
                data-dropdown-option
                data-value="{{ $optionValue }}"
                data-label="{{ $optionLabel }}"
                @disabled($optionDisabled)
            >{{ $optionLabel }}</button>
        @endforeach
        <div class="dispatcher-dropdown-no-results" data-dropdown-empty hidden>
            No matching options.
        </div>
    </div>
</div>
