@extends('layouts.dashboard', ['title' => 'Incident Records | ResQLink'])

@php
    $recordScopes = [
        'all' => 'All Records',
        'active' => 'Active',
        'archived' => 'Archived / Historical',
    ];
    $currentScope = $filters['scope'] ?? 'all';
    $categoryOptions = collect($categories)->mapWithKeys(fn ($category) => [$category => $category])->all();
    $statusOptions = collect($statuses)->mapWithKeys(fn ($status) => [$status => $status])->all();
@endphp

@section('content')
    <div class="header-row">
        <div>
            <h1>Incident Records</h1>
            <p>Review incident records or submit a new report. Existing records remain read-only.</p>
        </div>
        <a class="button" href="{{ route('admin.incidents.create') }}">Report Incident</a>
    </div>

    <form class="card record-filter-row" method="GET" action="{{ route('admin.incidents.index') }}" data-auto-submit-filters>
        @if ($currentScope !== 'all')
            <input type="hidden" name="scope" value="{{ $currentScope }}">
        @endif

        <label for="incident-search" class="sr-only">Search incidents</label>
        <input id="incident-search" name="search" value="{{ $filters['search'] ?? '' }}"
            placeholder="ID, reporter, category, location, persons, radius, date, notes, status, or severity"
            data-filter-search>

        <label for="incident-category-dropdown-trigger" class="sr-only">Category</label>
        <x-dropdown
            id="incident-category-dropdown"
            name="category"
            :options="$categoryOptions"
            :value="$filters['category'] ?? ''"
            placeholder="All categories"
        />

        <label for="incident-status-dropdown-trigger" class="sr-only">Status</label>
        <x-dropdown
            id="incident-status-dropdown"
            name="status"
            :options="$statusOptions"
            :value="$filters['status'] ?? ''"
            placeholder="All statuses"
        />

    </form>

    <section class="card" aria-label="Incident search results">
        <nav class="record-scope-nav status-filter-chips" aria-label="Record scope">
            @foreach ($recordScopes as $scope => $label)
                <a
                    class="record-scope-item status-filter-chip {{ $currentScope === $scope ? 'active' : '' }}"
                    href="{{ route('admin.incidents.index', array_filter(['search' => $filters['search'] ?? null, 'category' => $filters['category'] ?? null, 'status' => $filters['status'] ?? null, 'scope' => $scope === 'all' ? null : $scope])) }}"
                >{{ $label }} <span class="record-scope-count status-filter-count">{{ $recordCounts[$scope] }}</span></a>
            @endforeach
        </nav>

        <p class="record-summary">
            Showing {{ $incidents->firstItem() ?? 0 }}–{{ $incidents->lastItem() ?? 0 }}
            of {{ $incidents->total() }} incidents
        </p>

        <div class="table-scroll">
            <table class="record-table">
                <thead>
                    <tr>
                        <th scope="col">Incident ID</th>
                        <th scope="col">Reporter</th>
                        <th scope="col">Category</th>
                        <th scope="col">Persons</th>
                        <th scope="col">Barangay</th>
                        <th scope="col">Landmark</th>
                        <th scope="col">Reported</th>
                        <th scope="col">Status</th>
                        <th scope="col">Severity</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($incidents as $incident)
                        <tr
                            class="row-navigation"
                            data-row-navigation
                            data-row-url="{{ route('admin.incidents.show', $incident) }}"
                            tabindex="0"
                            aria-label="View incident INC-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }} details"
                        >
                            <td>INC-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ $incident->reporter?->name ?? $incident->volunteer?->name ?? '—' }}</td>
                            <td>{{ $incident->category ?? '—' }}</td>
                            <td>{{ $incident->affected_population ?? $incident->persons_count ?? '—' }}</td>
                            <td>{{ $incident->barangay ?? '—' }}</td>
                            <td>{{ $incident->nearest_landmark ?? $incident->landmark ?? '—' }}</td>
                            <td>{{ ($incident->reported_at ?? $incident->created_at)?->timezone(config('app.timezone'))->format('M d, Y H:i') ?? '—' }}</td>
                            <td>
                                <span class="badge status-{{ strtolower($incident->status ?? 'unknown') }}">{{ $incident->status ?? '—' }}</span>
                            </td>
                            <td><span class="badge severity-{{ strtolower($incident->severity ?? 'unrated') }}">{{ $incident->severity ?? '—' }}</span></td>
                            <td><a class="button secondary dispatcher-view-button" href="{{ route('admin.incidents.show', $incident) }}">View</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">
                                {{ $currentScope === 'archived' ? 'No archived incidents found.' : 'No matching incidents found.' }}
                                Try changing or clearing the filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-resqlink-pagination :paginator="$incidents" :per-page="$perPage" />
    </section>
@endsection
