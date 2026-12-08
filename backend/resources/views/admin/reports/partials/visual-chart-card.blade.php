<section
    class="chart-card report-visual-chart"
    aria-labelledby="{{ Str::slug($title) }}-title"
    data-chart-card
    data-chart-type="{{ $type }}"
    data-chart-color-mode="{{ $colorMode ?? 'series' }}"
    data-chart-series="{{ json_encode($series, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
    data-chart-legend="{{ $legend }}"
    data-chart-unit="{{ $unit }}"
>
    <h2 id="{{ Str::slug($title) }}-title" class="chart-title">{{ $title }}</h2>
    @if ($type === 'line')
        <p class="report-chart-context">{{ $unit }}</p>
    @endif
    @if (($available ?? true) === false)
        <p>Response team data is unavailable. Apply pending database migrations to enable this summary.</p>
    @else
        <div
            class="report-chart-plot"
            data-chart-plot
            role="img"
            aria-label="{{ $title }} chart"
        ></div>
        <ul class="report-chart-legend" data-chart-legend-list aria-label="{{ $title }} legend"></ul>
        <p class="report-chart-empty" data-chart-empty hidden>No {{ strtolower($legend) }} for the selected report filters.</p>
    @endif
</section>
