# Task 4 — Admin Incident Records and Reports

## Seeder Credentials — Read First

The current `DatabaseSeeder` creates the roles and development accounts below:

| Role | Username | Email | Password |
| --- | --- | --- | --- |
| Admin | `admin` | `admin@resqlink.local` | `Admin@12345` |
| Dispatcher | `Angela` | `a@gmail.com` | `admin123` |
| Volunteer | `volunteer` | `volunteer@resqlink.local` | `Volunteer@12345` |

These are development credentials only. The seeded volunteer is verified for
web login. Values can be overridden with the corresponding environment variables.

**Assigned owner:** Monique
**Primary system user:** Admin / Data Management Personnel  
**Platform:** Laravel Blade, Bootstrap 5, MySQL, and Laravel report logic  
**Priority:** Must

## Local map requirement

This task must consume incident location data from the local MySQL database and
must not add remote map, tile, geocoding, or CDN dependencies to admin pages or
report views. Administrative records and reports must continue to work without
internet access.

## Required pages and visibility

The page structure follows the Admin Control Panel in
`html/resqgroup.html`:

| Page or UI location | Required content |
| --- | --- |
| Admin sidebar | `User Management`, `Incident Records`, and `Reports` navigation items; visible only to Admin |
| Admin — Incident Records tab | Search field, category filter, status filter, archived/history access, and incident table |
| Admin — Incident Records table | Incident ID, reporter, category, affected persons, barangay, landmark, reported time, status, severity, and view action |
| Admin — Incident detail view | Full incident data and read-only status/history information; no dispatcher status controls |
| Admin — Reports tab | Report type selector (Daily, Weekly, Monthly), report date, expandable advanced filters, and report summary area |
| Admin — Reports summary cards | Total incidents, active incidents, received incidents, dispatched incidents, completed incidents for the selected period |
| Admin — Reports charts/tables | Responsive incident distribution charts (trends, category, status, barangay), incident details table, PDF, Excel, CSV, and print actions |
| Shared dashboard footer | Logged-in admin identity and Logout action |

The HTML reference presents `Incident Records` and `Reports` as Admin sidebar
tabs. The Laravel implementation may split them into resource pages, provided
the same navigation labels, filters, tables, and report summaries remain easy
to find.
Admin incident category/status filters, the report type/period selectors, and
the report's advanced filters use the shared dropdown styling and matching
option hover behavior.

## System requirements covered

- Incident Data Access.
- Report Generation.
- Admin Dashboard requirements.
- Archived incident access.
- Laravel report generation and MySQL data aggregation.

## Scope

The owner will implement the administrative incident-record workspace and
periodic reporting. User account and volunteer-document management belongs to
Task 1; dispatcher operations belong to Task 3.

## Functional requirements

- `TASK4-001` An admin can view incident records.
- `TASK4-002` An admin can search incident records using relevant incident
  fields.
- `TASK4-003` An admin can filter records by incident category and workflow
  status.
- `TASK4-004` An admin can access archived and historical incidents.
- `TASK4-005` The system can generate daily incident reports.
- `TASK4-006` The system can generate weekly incident reports.
- `TASK4-007` The system can generate monthly incident reports.
- `TASK4-008` Reports include incident trends, category, status, and barangay
  distributions, plus incident frequency statistics.
- `TASK4-009` Report results use persisted incident data and respect the
  selected reporting period.
- `TASK4-010` Unauthorized users cannot access admin records or reports.
- `TASK4-011` Admins can combine multi-select category, status, severity,
  barangay, response team, and incident ID or keyword report filters.
- `TASK4-012` Admins can review matching incident details and export or print
  the selected report as PDF, Excel, or CSV.
- `TASK4-013` Admins can choose Daily Incident Report, Weekly Incident Report,
  or Monthly Incident Report.
- `TASK4-014` Admins can select a report date in Asia/Manila; the report type
  determines the date range (daily = one day, weekly = Monday–Sunday,
  monthly = full month).

## Expected implementation outputs

- Admin incident-record routes using `admin.incidents.*` naming.
- Admin report routes using `admin.reports.*` naming.
- Controllers, query/service classes, requests, policies, report exporters, and Blade views.
- Views under `resources/views/admin/incidents/` and
  `resources/views/admin/reports/`.
- Reusable filters and report summary partials.

## Dependencies and handoff

Depends on Task 2 for incident fields and Task 3 for status history and archive
behavior. Coordinate report definitions with the database owner and avoid
duplicating dispatcher queue logic.

## Acceptance criteria

The feature is complete when:

- An admin can view, search, and filter incident records by category and status.
- Archived and historical records can be accessed without changing their data.
- Daily, weekly, and monthly report periods produce the correct scoped results.
- Reports include category distribution, barangay distribution, status summary,
  and frequency statistics from persisted incident data.
- Advanced report filters apply to all summaries and matching incident details.
- Admins can review paginated incident details, download PDF/Excel/CSV exports,
  and print the selected report.
- Each report type shows its matching persisted metrics, charts, or incident rows.
- Date ranges reject invalid dates and an end date earlier than the start date.
- Empty periods display a clear empty state rather than incorrect totals.
- Admin-only pages and actions reject unauthorized users.
- Report behavior and field definitions are documented.

## Task folder label

This document belongs to **Task 4 — Admin Incident Records and Reports**.

## Implementation note — TASK4

Admin records support persisted search (incident ID or `INC-####`, reporter
identity, text and numeric incident fields, and report date), category/status
filters, pagination, and read-only detail/history access. Search and filtering
live in `App\Queries\AdminIncidentRecordQuery`. Archived and historical records
are reached through a read-only `all` / `active` / `archived` scope on the
records page, where the terminal `Completed` status marks archived records; no
incident data is changed and no migration is required.

Reports are built by `App\Services\AdminIncidentReportService` and support
Daily Incident Report, Weekly Incident Report, and Monthly Incident Report
types with category, barangay, status, and frequency aggregations.
Empty periods return zero totals and an explicit empty state. Date windows use
Asia/Manila, inclusive selected dates, and start-inclusive/end-exclusive query
boundaries; `created_at` remains the fallback for legacy incidents without
`reported_at`. Coverage is defined in
backend/tests/Feature/AdminRecordsAndReportsTest.php. The existing coverage
checks report period boundaries, persisted totals, and empty-period behavior.

The report page supports multiple category, status, severity, barangay, and
response team selections plus incident ID or keyword search. Values come from
existing incident fields, response-team records, dispatch assignments, and
incident history. These filters apply together to KPI totals, distributions,
response-time averages, team dispatch counts, incident detail rows, pagination,
and CSV export. Apply Filters submits the selection; Clear Filters clears only
the advanced filters while preserving the report type and date range. Incident
details use the shared admin record table styles and pagination. Its report
search matches incident ID, reporter, category, and barangay. Reported date,
category, status, and severity are sortable within the selected report scope.
Page-size changes preserve all selected report filters, and View opens the
existing admin incident detail route. Report KPIs
show persisted total, active, received, dispatched, completed, and archived
counts plus response-time averages. Completed incidents are also archived under
the existing admin record scope; missing or invalid timestamp pairs do not enter
response-time averages, and an empty average displays a dash. The admin-only
`admin.reports.export` route exports the generated report selection as CSV,
Excel, or PDF, independent of table pagination. CSV retains its report window,
selected filters, summary distributions, and all matching incident details.
Excel includes Summary and Incident Records worksheets with the existing
ResQLink colors, logo, formatted metrics, trend/distribution data, filters,
freeze panes, and conditional status/severity fills. PDF includes the logo,
report title, range, filters, KPIs, six charts, and paginated incident details.
The browser Print action prints the current report content and hides navigation,
configuration controls, pagination, and action buttons. Export downloads and
printing use persisted report data and existing PHP/runtime capabilities; no
third-party export or chart dependency is added.
The report configuration keeps its advanced filters equal-width and responsive,
shows dates in `YYYY-MM-DD` format, and updates period guidance with the selected
reporting period.

`TASK4` report analytics include persisted, selected-period and advanced-filter
scoped charts for incident trends (line), category (horizontal bar), status
(donut), severity (bar), barangay (horizontal bar), and dispatches by response
team (bar). Each chart includes labels, a legend, accurate series percentages,
and an empty state. They render
with inline SVG and the shared ResQLink chart/status tokens; no external chart
library or mock data is used. The team chart keeps the existing fallback when
response-team tables or history fields are unavailable.

Routes, permissions, search fields, report definitions, field meanings, and
dependencies are documented in
[the TASK4 implementation note](../implementation/admin-records-and-reports-feature.md).

## Frontend/backend split

The split below defines the concrete interface and server responsibilities for
each approved TASK4 requirement.

- **`TASK4-001`** Admins can access persisted incident records.
  - Frontend: Build the admin incident-records view.
  - Backend: Provide admin-authorized record access.
- **`TASK4-002`** Admins can search records by relevant fields.
  - Frontend: Provide search controls and matching results.
  - Backend: Search persisted records by approved fields.
- **`TASK4-003`** Admins can filter records by category and workflow status.
  - Frontend: Provide category and status filters.
  - Backend: Apply validated filters to persisted records.
- **`TASK4-004`** Admins can retrieve archived and historical incidents.
  - Frontend: Provide archived and historical record views.
  - Backend: Retrieve those records under admin authorization.
- **`TASK4-005`** Admins can generate daily reports.
  - Frontend: Provide a daily period selector and results view.
  - Backend: Generate daily results from persisted data.
- **`TASK4-006`** Admins can generate weekly reports.
  - Frontend: Provide a weekly period selector and results view.
  - Backend: Generate weekly results from persisted data.
- **`TASK4-007`** Admins can generate monthly reports.
  - Frontend: Provide a monthly period selector and results view.
  - Backend: Generate monthly results from persisted data.
- **`TASK4-008`** Reports include category, barangay, status, and frequency statistics.
  - Frontend: Display labeled trend, category, status, and barangay charts with legends and empty states.
  - Backend: Aggregate the chart series from persisted, period-scoped and filtered records.
- **`TASK4-009`** Report results are scoped to the selected reporting period.
  - Frontend: Show the selected period and result scope.
  - Backend: Enforce the selected period in queries and aggregation.
- **`TASK4-010`** Users without admin access cannot access records or reports.
  - Frontend: Show an unauthorized state.
  - Backend: Enforce authorization for all admin record/report routes.
- **`TASK4-011`** Admins can combine report category, status, severity, barangay,
  response team, and incident ID or keyword filters.
  - Frontend: Keep multi-select filters and keyword search in the expandable report configuration.
  - Backend: Apply validated filters together to report metrics, charts, and incident rows.
- **`TASK4-012`** Admins can inspect report incidents and export the selected report.
  - Frontend: Show a paginated incident table and an export action.
  - Backend: Export matching persisted rows as CSV, Excel, or PDF and retain
    admin-only access; browser printing uses the current report view.
- **`TASK4-013`** Admins can select Daily Incident Report, Weekly Incident Report, or Monthly Incident Report.
  - Frontend: Provide the report type selector and matching report content.
  - Backend: Build selected output from persisted incidents.
- **`TASK4-014`** Admins can select a report date in Asia/Manila.
  - Frontend: Provide a date picker; the report type determines the date range.
  - Backend: Validate the date and scope it to Asia/Manila.
