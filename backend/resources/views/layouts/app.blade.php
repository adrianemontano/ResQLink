<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'ResQLink') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/resqlink-tokens.css') }}?v=20261123">
    <link rel="stylesheet" href="{{ asset('css/resqlink-theme.css') }}?v=20261123">
    <link rel="stylesheet" href="{{ asset('css/resqlink-badges.css') }}?v=20261123">
    <link rel="stylesheet" href="{{ asset('css/resqlink-dashboard.css') }}?v=20261123">
    <link rel="stylesheet" href="{{ asset('css/resqlink-incident-card.css') }}?v=20261123">
    <link rel="stylesheet" href="{{ asset('css/resqlink-widgets.css') }}?v=20261123">
    <link rel="stylesheet" href="{{ asset('css/resqlink-status-filters.css') }}?v=20261123">
    <link rel="stylesheet" href="{{ asset('css/resqlink-map.css') }}?v=20261123">
    <link rel="stylesheet" href="{{ asset('css/resqlink-design-system.css') }}?v=20261130-admin-dropdowns">
    <link rel="stylesheet" href="{{ asset('css/resqlink-shared-ui.css') }}?v=20261202-team-form-rows">
    <link rel="stylesheet" href="{{ asset('css/resqlink-refresh.css') }}?v=20261126">
    <link rel="stylesheet" href="{{ asset('css/resqlink-refresh-shell.css') }}?v=20261126">
    <link rel="stylesheet" href="{{ asset('css/resqlink-responsive.css') }}?v=20261204-merge">
    <link rel="stylesheet" href="{{ asset('css/resqlink-layout-scroll.css') }}?v=20261202-sidebar-scroll">
    <link rel="stylesheet" href="{{ asset('css/account.css') }}?v=20261204-redesign">
    <link rel="stylesheet" href="{{ asset('css/user-profile-picture.css') }}?v=20261204-redesign">
    <link rel="stylesheet" href="{{ asset('css/resqlink-profile-forms.css') }}?v=20261204-redesign-2">
    <link rel="stylesheet" href="{{ asset('css/resqlink-forms.css') }}?v=20261204-merge">
    <link rel="stylesheet" href="{{ asset('css/resqlink-footer.css') }}?v=20261123">
    <link rel="stylesheet" href="{{ asset('css/resqlink-utilities.css') }}?v=20261204-merge">
    <link rel="stylesheet" href="{{ asset('css/dispatcher-dropdowns.css') }}?v=20261202-user-filters">
    <script src="{{ asset('js/dispatcher-dropdowns.js') }}?v=20261130-admin-dropdowns" defer></script>
    <script src="{{ asset('js/resqlink-filter-auto-submit.js') }}?v=20261202" defer></script>
    @if (auth()->check() && auth()->user()->hasRole(['dispatcher', 'admin']))
        <link rel="stylesheet" href="{{ asset('css/dispatcher-theme.css') }}?v=20261202-user-document-actions">
        <link rel="stylesheet" href="{{ asset('css/dispatcher-notifications.css') }}?v=20261204-merge">
    @endif
    @if (auth()->check() && auth()->user()->hasRole('admin'))
        <link rel="stylesheet" href="{{ asset('css/admin-module-accordions.css') }}?v=20261202-reports-link">
        <link rel="stylesheet" href="{{ asset('css/admin-user-details.css') }}?v=20261202-user-document-upload">
    @endif
    <link rel="stylesheet" href="{{ asset('css/resqlink-pagination.css') }}?v=20261128-2">
    @stack('styles')
    {{-- One button colour system for every role; loaded last so it wins over role and page styles. --}}
    <link rel="stylesheet" href="{{ asset('css/resqlink-buttons.css') }}?v=20261211-shape2">
    <script src="{{ asset('js/responsive-tables.js') }}" defer></script>
    <script src="{{ asset('js/resqlink-row-navigation.js') }}?v=20261202" defer></script>
    <script src="{{ asset('js/resqlink-forms.js') }}?v=20261128-dropdown-validation" defer></script>
</head>
<body>
    <x-toast />
    @yield('body')
    @stack('scripts')
</body>
</html>
