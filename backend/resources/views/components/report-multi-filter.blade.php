@props([
    'name',
    'label',
    'options' => [],
    'selected' => [],
    'placeholder' => 'All options',
])

@php
    $selectedValues = array_map('strval', (array) $selected);
    $selectedLabels = collect($options)
        ->filter(fn ($optionLabel, $optionValue) => in_array((string) $optionValue, $selectedValues, true))
        ->values();
    $selectedCount = $selectedLabels->count();
    $summaryLabel = match (true) {
        $selectedCount === 0 => $placeholder,
        $selectedCount === 1 => $selectedLabels->first(),
        default => $selectedCount.' selected',
    };
@endphp

<div class="report-multi-filter" data-report-multi-filter data-label="{{ $label }}" data-placeholder="{{ $placeholder }}">
    <span class="report-multi-filter-label">{{ $label }}</span>
    <details class="report-multi-filter-control">
        <summary aria-label="{{ $label }}: {{ $summaryLabel }}">
            <span data-report-filter-summary>{{ $summaryLabel }}</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </summary>
        <div class="report-multi-filter-options" role="group" aria-label="{{ $label }}">
            @forelse ($options as $optionValue => $optionLabel)
                <label class="report-multi-filter-option">
                    <input
                        type="checkbox"
                        name="{{ $name }}[]"
                        value="{{ $optionValue }}"
                        data-report-filter-option
                        data-label="{{ $optionLabel }}"
                        @checked(in_array((string) $optionValue, $selectedValues, true))
                    >
                    <span>{{ $optionLabel }}</span>
                </label>
            @empty
                <p class="report-multi-filter-empty">No options available.</p>
            @endforelse
        </div>
    </details>
</div>
