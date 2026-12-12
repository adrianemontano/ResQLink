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
        'Reported' => 'Reported',
        'Received' => 'Received',
        'Dispatched' => 'Dispatched',
        Incident::STATUS_COMPLETED => 'Completed',
    ];
    $reportTitle = $reportTypes[$reportType] ?? 'Daily Incident Report';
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
    $frequencyUnit = $period === 'monthly' ? 'month' : 'day';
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
    $barangayChartData = $toChartSeries($byBarangay);
    $frequencyChartData = collect($byFrequency)->map(function ($row) use ($period, $timezone) {
        $date = \Carbon\CarbonImmutable::parse($row['date'], $timezone);

        return [
            'label' => $period === 'monthly' ? $date->format('M Y') : $date->format('M j'),
            'detail' => $row['date'],
            'value' => (int) $row['total'],
        ];
    })->values()->all();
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
        <input type="hidden" name="per_page" value="{{ $perPage }}">
        <div class="report-filter-heading">
            <h2 class="chart-title">Report configuration</h2>
            <p data-report-period-description>Choose a report type. The date range is set automatically for Daily, Weekly, or Monthly. Dates use Asia/Manila.</p>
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
                <label for="report-date">Report Date <span class="report-date-format">(YYYY-MM-DD)</span></label>
                <div class="report-date-control">
                    <input id="report-date" type="date" lang="en-CA" name="date" value="{{ old('date', $startDate->toDateString()) }}" required data-report-date-input @if ($errors->has('date')) aria-invalid="true" class="is-invalid" @endif>
                    <span class="report-date-display" data-report-date-display aria-hidden="true">{{ old('date', $startDate->toDateString()) }}</span>
                </div>
                @error('date')<small class="report-filter-error" role="alert">{{ $message }}</small>@enderror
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
                <input type="hidden" name="date" value="{{ $startDate->toDateString() }}">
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

    @unless ($hasIncidents)
        <p class="card" role="status">No incident data in this period. All totals are zero.</p>
    @endunless

    @include('admin.reports.partials.visual-charts')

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
                        <th scope="col">Reported</th>
                        <th scope="col">Reporter</th>
                        <th scope="col">Category</th>
                        <th scope="col">Persons</th>
                        <th scope="col">Barangay</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($incidents as $incident)
                        <tr>
                            <td>INC-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ ($incident->reported_at ?? $incident->created_at)?->timezone($timezone)->format('M d, Y H:i') ?? '—' }}</td>
                            <td>{{ $incident->reporter?->name ?? $incident->volunteer?->name ?? '—' }}</td>
                            <td>{{ $incident->category ?? '—' }}</td>
                            <td>{{ $incident->affected_population ?? $incident->persons_count ?? '—' }}</td>
                            <td>{{ $incident->barangay ?? '—' }}</td>
                            <td><span class="badge status-{{ strtolower($incident->status ?? 'unknown') }}">{{ $incident->status ?? '—' }}</span></td>
                            <td><a class="button secondary dispatcher-view-button" href="{{ route('admin.incidents.show', $incident) }}">View</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">No incidents match this reporting period and filter selection.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-resqlink-pagination :paginator="$incidents" :per-page="$perPage" :preserve-array-parameters="true" />
    </section>
@endsection
