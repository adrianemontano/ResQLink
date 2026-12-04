@extends('layouts.dashboard', ['title' => 'Reports | ResQLink'])

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-reports.css') }}?v=20261202-task4-report-ui">
    <link rel="stylesheet" href="{{ asset('css/admin-report-charts.css') }}?v=20261202-task4-report-charts">
    <link rel="stylesheet" href="{{ asset('css/admin-reports-print.css') }}?v=20261202-task4-report-export">
@endpush
@push('scripts')
    <script src="{{ asset('js/admin-reports-period.js') }}?v=20261202-task4-report-ui"></script>
    <script src="{{ asset('js/admin-reports-filters.js') }}?v=20261202-task4-report-filters"></script>
    <script src="{{ asset('js/admin-reports-charts.js') }}?v=20261202-task4-report-charts"></script>
    <script src="{{ asset('js/admin-reports-print.js') }}?v=20261202-task4-report-export"></script>
@endpush

@php
    use App\Models\Incident;

    $statusLabels = [
        'Reported' => 'Active — Reported',
        'Received' => 'Active — Received',
        'Dispatched' => 'Active — Dispatched',
        Incident::STATUS_COMPLETED => 'Archived — Completed',
    ];
    $reportTitle = $reportTypes[$reportType] ?? 'Incident Summary';
    $frequencyUnit = match ($period) {
        'quarterly', 'yearly' => 'month',
        default => 'day',
    };
    $activeFilterCount = collect($filters)->filter(fn ($value) => filled($value))->count();
    $appliedFilterSummary = collect($filters)->map(function ($values, $filter) use ($filterOptions) {
        $filterLabels = [
            'category' => 'Incident Category', 'status' => 'Incident Status', 'severity' => 'Severity',
            'barangay' => 'Barangay', 'response_team' => 'Response Team', 'search' => 'Incident ID or keyword search',
        ];
        $selected = $filter === 'search' ? [$values] : (array) $values;
        $options = $filterOptions[$filter] ?? [];
        $labels = collect($selected)->map(fn ($value) => $options[(string) $value] ?? $value)->implode(', ');

        return ($filterLabels[$filter] ?? ucfirst($filter)).': '.$labels;
    })->implode(' | ');
    $exportFormat = in_array(request('format'), ['csv', 'xlsx', 'pdf'], true) ? request('format') : 'csv';
    $generatedAt = \Carbon\CarbonImmutable::now($timezone);
    $toChartSeries = fn ($rows) => collect($rows)->map(fn ($row) => [
        'label' => (string) $row->label,
        'value' => (int) $row->total,
    ])->values()->all();
    $categoryChartData = $toChartSeries($byCategory);
    $statusChartData = collect($byStatus)->map(fn ($row) => [
        'label' => $statusLabels[$row->label] ?? $row->label,
        'colorKey' => $row->label,
        'value' => (int) $row->total,
    ])->values()->all();
    $severityChartData = $toChartSeries($bySeverity);
    $barangayChartData = $toChartSeries($byBarangay);
    $teamChartData = $byTeam->map(fn ($row) => [
        'label' => (string) $row->label,
        'value' => (int) $row->total,
    ])->values()->all();
    $frequencyChartData = collect($byFrequency)->map(function ($row) use ($period, $timezone) {
        $date = \Carbon\CarbonImmutable::parse($row['date'], $timezone);

        return [
            'label' => in_array($period, ['quarterly', 'yearly'], true) ? $date->format('M Y') : $date->format('M j'),
            'detail' => $row['date'],
            'value' => (int) $row['total'],
        ];
    })->values()->all();
    $reportSortUrl = fn (string $column) => route('admin.reports.index', array_merge(request()->query(), [
        'sort' => $column,
        'direction' => $sortBy === $column && $sortDirection === 'asc' ? 'desc' : 'asc',
        'page' => 1,
    ]));
@endphp

@section('content')
    <section class="report-print-summary" aria-label="Printed report information">
        <div class="report-print-brand">
            <img src="{{ asset('images/resqlink-logo.png') }}" alt="ResQLink">
            <span>System Report</span>
        </div>
        <h1>{{ $reportTitle }}</h1>
        <p>Reporting period: {{ $startDate->format('Y-m-d') }} to {{ $endDate->format('Y-m-d') }} | {{ $timezone }}</p>
        <p>Applied filters: {{ $appliedFilterSummary !== '' ? $appliedFilterSummary : 'None' }}</p>
        <p>Generated: {{ $generatedAt->format('Y-m-d H:i') }} {{ $timezone }}</p>
    </section>
    <div class="header-row">
        <div>
            <h1>System Reports</h1>
            <p>{{ $reportTitle }} calculated from persisted records.</p>
        </div>
    </div>
    <div class="card report-filter-card">
    <form id="report-configuration-form" class="report-config-form" method="GET" action="{{ route('admin.reports.index') }}" data-report-configuration>
        <input type="hidden" name="sort" value="{{ $sortBy }}">
        <input type="hidden" name="direction" value="{{ $sortDirection }}">
        <input type="hidden" name="per_page" value="{{ $perPage }}">
        <div class="report-filter-heading">
            <h2 class="chart-title">Report configuration</h2>
            <p data-report-period-description>Choose a report type and date range. Dates use Asia/Manila.</p>
        </div>

        <div class="report-period-fields">
            <div class="report-filter-field">
                <label for="report-type-dropdown-trigger">Report Type</label>
                <x-dropdown
                    id="report-type-dropdown"
                    name="report_type"
                    :options="$reportTypes"
                    :value="$reportType"
                    placeholder="Select a report type"
                />
            </div>
            <div class="report-filter-field">
                <label for="report-period-dropdown-trigger">Reporting Period</label>
                <x-dropdown
                    id="report-period-dropdown"
                    name="period"
                    :options="$reportPeriods"
                    :value="$period"
                    placeholder="Select a trend interval"
                />
            </div>
            <div class="report-filter-field">
                <label for="report-start-date">Start Date <span class="report-date-format">(YYYY-MM-DD)</span></label>
                <div class="report-date-control">
                    <input id="report-start-date" type="date" lang="en-CA" name="start_date" value="{{ old('start_date', $startDate->toDateString()) }}" required data-report-date-input @if ($errors->has('start_date')) aria-invalid="true" class="is-invalid" @endif>
                    <span class="report-date-display" data-report-date-display aria-hidden="true">{{ old('start_date', $startDate->toDateString()) }}</span>
                </div>
                @error('start_date')<small class="report-filter-error" role="alert">{{ $message }}</small>@enderror
            </div>
            <div class="report-filter-field">
                <label for="report-end-date">End Date <span class="report-date-format">(YYYY-MM-DD)</span></label>
                <div class="report-date-control">
                    <input id="report-end-date" type="date" lang="en-CA" name="end_date" value="{{ old('end_date', $endDate->toDateString()) }}" required data-report-date-input @if ($errors->has('end_date')) aria-invalid="true" class="is-invalid" @endif>
                    <span class="report-date-display" data-report-date-display aria-hidden="true">{{ old('end_date', $endDate->toDateString()) }}</span>
                </div>
                @error('end_date')<small class="report-filter-error" role="alert">{{ $message }}</small>@enderror
            </div>
        </div>

        <details class="report-advanced-filters" @if ($activeFilterCount > 0) open @endif>
            <summary>
                <span>Advanced Filters</span>
                <span class="report-filter-count">{{ $activeFilterCount > 0 ? $activeFilterCount.' applied' : 'Optional' }}</span>
                <svg class="report-advanced-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="report-advanced-filter-grid">
                <x-report-multi-filter name="category" label="Incident Category" :options="$filterOptions['category']" :selected="$filters['category'] ?? []" placeholder="All categories" />
                <x-report-multi-filter name="status" label="Incident Status" :options="$filterOptions['status']" :selected="$filters['status'] ?? []" placeholder="All statuses" />
                <x-report-multi-filter name="severity" label="Severity" :options="$filterOptions['severity']" :selected="$filters['severity'] ?? []" placeholder="All severities" />
                <x-report-multi-filter name="barangay" label="Barangay" :options="$filterOptions['barangay']" :selected="$filters['barangay'] ?? []" placeholder="All barangays" />
                <x-report-multi-filter name="response_team" label="Response Team" :options="$filterOptions['response_team']" :selected="$filters['response_team'] ?? []" placeholder="All response teams" />
                <div class="report-filter-field report-keyword-filter">
                    <label for="report-search">Search Incident ID, Reporter, Category, or Barangay</label>
                    <input id="report-search" type="search" name="search" maxlength="100" placeholder="Incident ID, reporter, category, or barangay" value="{{ $filters['search'] ?? '' }}">
                </div>
            </div>
            <div class="report-advanced-actions">
                <button class="button" type="submit">Apply Filters</button>
                <button class="button secondary" type="button" data-clear-report-filters>Clear Filters</button>
            </div>
        </details>

        <p class="report-filter-window">
            Report window: [{{ $from->format('Y-m-d H:i') }}, {{ $until->format('Y-m-d H:i') }})
            {{ $timezone }}.
        </p>
    </form>

        <div class="report-filter-actions">
            <button class="button" type="submit" form="report-configuration-form">Generate Report</button>
            <a class="button secondary" href="{{ route('admin.reports.index') }}">Reset Filters</a>
            <form class="report-export-form" method="GET" action="{{ route('admin.reports.export') }}">
                <input type="hidden" name="report_type" value="{{ $reportType }}">
                <input type="hidden" name="period" value="{{ $period }}">
                <input type="hidden" name="start_date" value="{{ $startDate->toDateString() }}">
                <input type="hidden" name="end_date" value="{{ $endDate->toDateString() }}">
                @foreach ($filters as $key => $value)
                    @if (is_array($value))
                        @foreach ($value as $selectedValue)
                            <input type="hidden" name="{{ $key }}[]" value="{{ $selectedValue }}">
                        @endforeach
                    @elseif (is_scalar($value))
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
            <div class="report-export-actions">
                <div class="report-export-format">
                    <label class="sr-only" for="report-export-format-trigger">Export format</label>
                    <x-dropdown
                        id="report-export-format"
                        name="format"
                        :options="['csv' => 'CSV', 'xlsx' => 'Excel (.xlsx)', 'pdf' => 'PDF']"
                        :value="$exportFormat"
                        placeholder="Select export format"
                    />
                </div>
                <button class="button secondary" type="submit">Export Report</button>
                <button class="button secondary" type="button" data-report-print>Print</button>
            </div>
            </form>
        </div>
    </div>

    <section class="report-kpi-section" aria-label="Incident overview">
        <h2 class="chart-title">Incident overview</h2>
        <div class="report-kpi-grid">
            <div class="report-stat">
                <div class="report-stat-val">{{ $incidentCounts['total'] }}</div>
                <div class="report-stat-label">Total Incidents</div>
            </div>
            <div class="report-stat">
                <div class="report-stat-val">{{ $incidentCounts['active'] }}</div>
                <div class="report-stat-label">Active Incidents</div>
            </div>
            <div class="report-stat">
                <div class="report-stat-val">{{ $incidentCounts['received'] }}</div>
                <div class="report-stat-label">Received Incidents</div>
            </div>
            <div class="report-stat">
                <div class="report-stat-val">{{ $incidentCounts['dispatched'] }}</div>
                <div class="report-stat-label">Dispatched Incidents</div>
            </div>
            <div class="report-stat">
                <div class="report-stat-val">{{ $incidentCounts['completed'] }}</div>
                <div class="report-stat-label">Completed Incidents</div>
            </div>
            <div class="report-stat">
                <div class="report-stat-val">{{ $incidentCounts['archived'] }}</div>
                <div class="report-stat-label">Archived Incidents</div>
            </div>
            <div class="report-stat">
                <div class="report-stat-val">{{ $responseMetrics['avgReceiveMinutes'] !== null ? $responseMetrics['avgReceiveMinutes'].'m' : '—' }}</div>
                <div class="report-stat-label">Average Time to Receive</div>
            </div>
            <div class="report-stat">
                <div class="report-stat-val">{{ $responseMetrics['avgDispatchMinutes'] !== null ? $responseMetrics['avgDispatchMinutes'].'m' : '—' }}</div>
                <div class="report-stat-label">Average Time to Dispatch</div>
            </div>
            <div class="report-stat">
                <div class="report-stat-val">{{ $responseMetrics['avgCompleteMinutes'] !== null ? $responseMetrics['avgCompleteMinutes'].'m' : '—' }}</div>
                <div class="report-stat-label">Average Time to Complete</div>
            </div>
            @if (in_array($reportType, ['incident_summary', 'incident_trends'], true))
                <div class="report-stat">
                    <div class="report-stat-val">{{ $daysWithIncidents }}</div>
                    <div class="report-stat-label">Days With Incidents</div>
                </div>
            @endif
        </div>
        <p class="report-kpi-note">Completed incidents are also included in the archived count under the existing admin records definition. Response averages use valid recorded timestamp pairs; a dash means no durations were available.</p>
    </section>

    @unless ($hasIncidents)
        <p class="card" role="status">No incident data in this period. All totals are zero.</p>
    @endunless

    @include('admin.reports.partials.visual-charts')

    @if (in_array($reportType, ['incident_summary', 'incident_details', 'dispatch_performance', 'response_time_analysis', 'incident_trends'], true))
    @php
        $showDispatchDetails = $reportType === 'dispatch_performance';
        $showResponseDetails = $reportType === 'response_time_analysis';
        $detailsColumnCount = 9 + ($showDispatchDetails ? 2 : 0) + ($showResponseDetails ? 3 : 0);
    @endphp
    <section class="card report-details-card" aria-labelledby="report-details-title">
        <div class="report-details-heading">
            <div>
                <h2 id="report-details-title" class="chart-title">Incident Details</h2>
                <p class="report-details-summary">
                    Showing {{ $incidents->firstItem() ?? 0 }}–{{ $incidents->lastItem() ?? 0 }} of {{ $incidents->total() }} incidents
                </p>
            </div>
        </div>

        <div class="table-scroll">
            <table class="record-table">
                <thead>
                    <tr>
                        <th scope="col">Incident ID</th>
                        <th scope="col" @if ($sortBy === 'reported') aria-sort="{{ $sortDirection === 'asc' ? 'ascending' : 'descending' }}" @endif>
                            <a class="report-table-sort" href="{{ $reportSortUrl('reported') }}" aria-label="Sort by reported date">
                                Reported
                                @if ($sortBy === 'reported')<span aria-hidden="true">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>@endif
                            </a>
                        </th>
                        @if ($showResponseDetails)
                            <th scope="col" class="report-print-optional">Received</th>
                            <th scope="col" class="report-print-optional">Dispatched</th>
                            <th scope="col" class="report-print-optional">Completed</th>
                        @endif
                        @if ($showDispatchDetails)
                            <th scope="col" class="report-print-optional">Dispatched</th>
                            <th scope="col" class="report-print-optional">Team</th>
                        @endif
                        <th scope="col">Reporter</th>
                        <th scope="col" @if ($sortBy === 'category') aria-sort="{{ $sortDirection === 'asc' ? 'ascending' : 'descending' }}" @endif>
                            <a class="report-table-sort" href="{{ $reportSortUrl('category') }}" aria-label="Sort by category">
                                Category
                                @if ($sortBy === 'category')<span aria-hidden="true">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>@endif
                            </a>
                        </th>
                        <th scope="col">Persons</th>
                        <th scope="col">Barangay</th>
                        <th scope="col" @if ($sortBy === 'status') aria-sort="{{ $sortDirection === 'asc' ? 'ascending' : 'descending' }}" @endif>
                            <a class="report-table-sort" href="{{ $reportSortUrl('status') }}" aria-label="Sort by status">
                                Status
                                @if ($sortBy === 'status')<span aria-hidden="true">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>@endif
                            </a>
                        </th>
                        <th scope="col" @if ($sortBy === 'severity') aria-sort="{{ $sortDirection === 'asc' ? 'ascending' : 'descending' }}" @endif>
                            <a class="report-table-sort" href="{{ $reportSortUrl('severity') }}" aria-label="Sort by severity">
                                Severity
                                @if ($sortBy === 'severity')<span aria-hidden="true">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>@endif
                            </a>
                        </th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($incidents as $incident)
                        <tr>
                            <td>INC-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ ($incident->reported_at ?? $incident->created_at)?->timezone($timezone)->format('M d, Y H:i') ?? '—' }}</td>
                            @if ($showResponseDetails)
                                <td class="report-print-optional">{{ $incident->received_at?->timezone($timezone)->format('M d, Y H:i') ?? '—' }}</td>
                                <td class="report-print-optional">{{ $incident->dispatched_at?->timezone($timezone)->format('M d, Y H:i') ?? '—' }}</td>
                                <td class="report-print-optional">{{ $incident->completed_at?->timezone($timezone)->format('M d, Y H:i') ?? '—' }}</td>
                            @endif
                            @if ($showDispatchDetails)
                                <td class="report-print-optional">{{ $incident->dispatched_at?->timezone($timezone)->format('M d, Y H:i') ?? '—' }}</td>
                                <td class="report-print-optional">{{ $incident->dispatchedTeam?->name ?? '—' }}</td>
                            @endif
                            <td>{{ $incident->reporter?->name ?? $incident->volunteer?->name ?? '—' }}</td>
                            <td>{{ $incident->category ?? '—' }}</td>
                            <td>{{ $incident->affected_population ?? $incident->persons_count ?? '—' }}</td>
                            <td>{{ $incident->barangay ?? '—' }}</td>
                            <td><span class="badge status-{{ strtolower($incident->status ?? 'unknown') }}">{{ $incident->status ?? '—' }}</span></td>
                            <td><span class="badge severity-{{ strtolower($incident->severity ?? 'unrated') }}">{{ $incident->severity ?? '—' }}</span></td>
                            <td><a class="button secondary dispatcher-view-button" href="{{ route('admin.incidents.show', $incident) }}">View</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $detailsColumnCount }}">No incidents match this reporting period and filter selection.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-resqlink-pagination :paginator="$incidents" :per-page="$perPage" :preserve-array-parameters="true" />
    </section>
    @endif
@endsection
