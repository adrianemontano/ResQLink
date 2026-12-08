<div class="report-chart-grid" aria-label="Report visual analytics">
    @include('admin.reports.partials.visual-chart-card', [
        'title' => 'Incident Trends', 'type' => 'line', 'series' => $frequencyChartData,
        'legend' => 'Incidents', 'unit' => $frequencyUnit === 'month' ? 'Monthly totals' : 'Daily totals',
    ])
    @include('admin.reports.partials.visual-chart-card', [
        'title' => 'Incidents by Category', 'type' => 'horizontal-bar', 'series' => $categoryChartData,
        'legend' => 'Incidents', 'unit' => 'incidents',
    ])
    @include('admin.reports.partials.visual-chart-card', [
        'title' => 'Incidents by Status', 'type' => 'donut', 'series' => $statusChartData,
        'legend' => 'Incidents', 'unit' => 'incidents',
    ])
    @include('admin.reports.partials.visual-chart-card', [
        'title' => 'Incidents by Severity', 'type' => 'bar', 'series' => $severityChartData,
        'legend' => 'Incidents', 'unit' => 'incidents', 'colorMode' => 'severity',
    ])
    @include('admin.reports.partials.visual-chart-card', [
        'title' => 'Incidents by Barangay', 'type' => 'horizontal-bar', 'series' => $barangayChartData,
        'legend' => 'Incidents', 'unit' => 'incidents',
    ])
    @include('admin.reports.partials.visual-chart-card', [
        'title' => 'Dispatches by Response Team', 'type' => 'bar', 'series' => $teamChartData,
        'legend' => 'Dispatches', 'unit' => 'dispatches', 'available' => $teamDispatchesAvailable,
        'colorMode' => 'dispatch',
    ])
</div>
