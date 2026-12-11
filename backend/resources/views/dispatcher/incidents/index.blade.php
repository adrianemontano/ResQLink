@extends('layouts.dashboard', ['title' => 'Incidents | ResQLink'])

@php
    $categoryOptions = ['' => 'All categories'] + collect($categories)
        ->mapWithKeys(fn ($category) => [$category => $category])
        ->all();
    $statusOptions = ['' => 'All statuses'] + collect($statuses)
        ->mapWithKeys(fn ($status) => [$status => $status])
        ->all();
    $severityOptions = ['' => 'All severities'] + collect($severities)
        ->mapWithKeys(fn ($severity) => [$severity => $severity])
        ->all();
    $barangayOptions = collect($barangays)
        ->mapWithKeys(fn ($barangay) => [$barangay => $barangay])
        ->all();
@endphp

@section('content')
    <div class="header-row">
        <div>
            <h1>Incident Management</h1>
            <p>Live queue of emergencies reported by Barangay Responders.</p>
        </div>
    </div>

    <form class="card filter-row incident-filter-row" method="GET" action="{{ route('dispatcher.incidents.index') }}" data-auto-submit-filters>
        <input type="hidden" name="per_page" value="{{ $perPage }}">
        <label>Category
            <x-dropdown
                name="category"
                :options="$categoryOptions"
                :value="request('category', '')"
                placeholder="All categories"
            />
        </label>
        <label>Status
            <x-dropdown
                name="status"
                :options="$statusOptions"
                :value="request('status', '')"
                placeholder="All statuses"
            />
        </label>
        <label>Severity
            <x-dropdown
                name="severity"
                :options="$severityOptions"
                :value="$selectedSeverity"
                placeholder="All severities"
            />
        </label>
        <label>Barangay
            <x-dropdown
                name="barangay"
                :options="$barangayOptions"
                :value="request('barangay', '')"
                placeholder="Search or select barangay"
                :searchable="true"
            />
        </label>
    </form>

    <section class="card incident-results" data-incident-results aria-live="polite">
        @include('dispatcher.incidents.partials.results')
    </section>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dispatcher-incident-ui.css') }}?v=20261211-shape">
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.querySelector('.filter-row');
            const results = document.querySelector('[data-incident-results]');
            if (!form || !results) return;
            let latestLoad = 0;

            const loadResults = async (url) => {
                const loadId = ++latestLoad;
                results.setAttribute('aria-busy', 'true');
                try {
                    const response = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!response.ok) throw new Error('Unable to load incidents.');
                    const updatedResults = document.createElement('div');
                    updatedResults.innerHTML = await response.text();
                    if (loadId !== latestLoad) return;
                    const currentPageSize = results.querySelector('#resqlink-pagination-per-page');
                    const updatedPageSize = updatedResults.querySelector('#resqlink-pagination-per-page');
                    if (currentPageSize && updatedPageSize) {
                        // Keep the initialized dropdown while replacing its surrounding results.
                        updatedPageSize.replaceWith(currentPageSize);
                    }
                    results.replaceChildren(...updatedResults.childNodes);
                    window.history.pushState({}, '', url);
                } catch (error) {
                    if (loadId !== latestLoad) return;
                    results.insertAdjacentHTML('afterbegin', '<p class="alert error">Unable to update incidents. Please try again.</p>');
                } finally {
                    if (loadId === latestLoad) results.removeAttribute('aria-busy');
                }
            };

            form.addEventListener('submit', (event) => {
                event.preventDefault();
                loadResults(new URL(form.action + '?' + new URLSearchParams(new FormData(form))).toString());
            });

            form.querySelector('a').addEventListener('click', (event) => {
                event.preventDefault();
                form.reset();
                loadResults(event.currentTarget.href);
            });

            results.addEventListener('click', (event) => {
                const link = event.target.closest('a');
                if (!link || !link.href.includes('/incidents?')) return;
                event.preventDefault();
                loadResults(link.href);
            });
        });
    </script>
@endpush
