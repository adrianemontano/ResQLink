# TASK4 — Admin Incident Records and Reports Feature

**Assigned owner:** Monique

## Scope

Task 4 provides the admin-only incident-record workspace and periodic reports
built entirely from persisted MySQL data. User and volunteer-document
management belongs to Task 1; dispatcher queue and status controls belong to
Task 3. Admins can add incident reports, while existing records remain
read-only. Admin submission is implemented by the TASK2 incident-reporting
workflow; this feature does not add an archive table or change dispatcher status
transitions or shared incident fields.

## Routes and permissions

All routes sit behind the `admin.` route group, which applies the `auth` and
`role:admin` middleware. Dispatchers, volunteers, inactive accounts, and
unauthenticated users cannot access these pages; non-admin users receive `403`.
The Admin sidebar shows Dashboard, Dispatch & Operations, Incidents, Reports,
Management, and Account in that order. Reports is a direct navigation item
aligned with the other module headings between Incidents and Management.
The Admin menu does not include the Dispatch Queue link; Dispatcher navigation
retains it. Volunteer navigation remains unchanged.

| Route name | Method and URI | Purpose |
| --- | --- | --- |
| `admin.incidents.index` | `GET /admin/incidents` | Searchable, filterable, paginated record log |
| `admin.incidents.create` | `GET /admin/incidents/create` | Admin incident report form |
| `admin.incidents.store` | `POST /admin/incidents` | Create a report attributed to the authenticated admin |
| `admin.incidents.show` | `GET /admin/incidents/{incident}` | Read-only detail with status history |
| `admin.reports.index` | `GET /admin/reports` | Daily, weekly, and monthly report summaries |
| `admin.reports.export` | `GET /admin/reports/export?format=csv` (or `xlsx` / `pdf`) | CSV, Excel, or PDF download of the selected report and matching incidents |

## Incident records

`GET /admin/incidents` renders a paginated table (10 records per page by
default, with 10/25/50 options, ordered by report time then ID). Clicking a
record row or its View action opens incident details. The table carries filters
carried through pagination links via `withQueryString()`. Admin team, user, and
incident lists share the same page controls and page-size selector. Team
availability uses the same pagination while retaining its search, status totals,
and status filters across pages; its search matches team names and team leaders.

Accepted query parameters:

| Parameter | Required | Behavior |
| --- | --- | --- |
| `search` | No | See search fields below |
| `category` | No | Exact category match |
| `status` | No | Exact workflow status match |
| `scope` | No | `all` (default), `active`, or `archived` |
| `page` | No | Pagination page |

Search matches:

- the incident ID, as a plain number or in the displayed `INC-####` form;
- the reporter or volunteer name, first/last name, email, or username (every
  word of a multi-word search must match);
- category, barangay, `landmark`, `nearest_landmark`, notes, status, and
  preliminary severity;
- affected persons, coordinates, and impact radius as text;
- the reported date (`reported_at`, falling back to `created_at`).

Search, filtering, and scoping are centralised in
`app/Queries/AdminIncidentRecordQuery.php` so the controller, tests, and any
future export feature share one definition of the record set. The controller
validates every parameter before querying.

### Record scope and archived access

Incidents with the terminal `Completed` status represent the archived and
historical portion of the record log. The scope switcher on the records page
exposes three read-only views, each showing a live record count:

- **All Records** — every incident.
- **Active** — every status except `Completed`.
- **Archived / Historical** — `Completed` records only.

Archived records keep their original data. Viewing, searching, and filtering
never mutate an incident, and no dispatcher status controls are rendered. This
satisfies `TASK4-004` without adding a separate archive table or migration.

The canonical workflow statuses are declared on `App\Models\Incident` as
`STATUS_REPORTED` and `STATUS_COMPLETED`, so views and queries reference the
same values instead of repeating status strings.

### Detail view

`GET /admin/incidents/{incident}` reads the incident's `reporter` and
`volunteer` relationships and its `history` entries with related dispatcher and
status. The reporter display falls back to the volunteer relationship when
`reported_by` is absent. Missing history displays an explicit empty state.

Affected persons and landmark read `affected_population`/`nearest_landmark`
first and fall back to the legacy `persons_count`/`landmark` columns, matching
the dispatcher views so both workspaces display identical values.

## Reports

`GET /admin/reports` accepts `report_type`, `period`, `start_date`, `end_date`,
and the advanced incident filters. Incident Category, Incident Status, Severity,
Barangay, and Response Team accept multiple selections; Incident ID or keyword
search matches existing incident and reporter fields. Report types are Incident
Summary, Incident Details, Dispatch Performance, Response Time Analysis, and
Incident Trends.
Periods are daily, weekly, monthly, quarterly, yearly, or custom. Start and end
dates are inclusive; the end date must not precede the start date. Missing dates
default to the selected period containing today's Asia/Manila date. The legacy
`date=YYYY-MM-DD` parameter remains supported and selects the corresponding
daily, weekly, monthly, quarterly, or yearly range.
The report type and period selectors use the shared dropdown component. Advanced
filters use the existing form colors, typography, borders, and checkbox tokens.

Reports explicitly use `Asia/Manila` for date selection, window boundaries, and
incident time display; the application-wide timezone setting is unchanged.
Database queries use a start-inclusive/end-exclusive window, with the end
boundary set to midnight after the selected end date. Daily, weekly,
monthly, quarterly, and yearly selections also set their matching date range
presets from the selected start-date anchor; admins can refine the start and end
dates afterward. Daily, weekly, monthly, and custom trend results retain daily
counts; quarterly and yearly trend results group by month. The page displays
the timezone and window boundaries. Queries use `reported_at`, falling back to
`created_at` for legacy incidents where `reported_at` is null.

Reports calculate total incidents and distributions by category, barangay, and
status and severity from persisted incidents in the selected window. The page
also shows total, active, received, dispatched, completed, and archived incident
counts plus response-time averages and team dispatch counts. Every KPI uses the
same date and filter scope as the report. Active is the filtered total less
completed; the existing admin records scope treats Completed incidents as
archived/history, so the completed and archived counts are equal. Response-time
averages use only valid recorded timestamp pairs, and an unavailable average is
shown as a dash. Daily, weekly, monthly, and custom frequency uses
calendar dates; quarterly and yearly frequency uses months. Empty buckets are
included as zero totals, and an empty window returns an explicit empty state.

The report configuration groups report type, reporting period, start/end dates,
Generate Report, Reset Filters, and Export Report controls with expandable
advanced filters for incident category, incident status, severity, barangay,
response team, and incident ID or keyword search. Apply Filters submits all
selected filters together; Clear Filters removes those advanced selections
while keeping the selected report type and date range. Selected filters are
applied to all report totals, charts, response metrics, team dispatch counts,
incident details, and CSV export. Incident Summary retains the overview, status,
distribution, trend, and details sections; Incident Details focuses on matching records;
Dispatch Performance shows response-team dispatches and dispatch timing;
Response Time Analysis shows response averages and per-incident timestamps;
Incident Trends shows grouped incident frequency. KPI cards use the shared
stat-card style. The report page displays six period- and filter-scoped
visualizations: incident trends (line), category and barangay (horizontal bars),
status (donut), severity, and response-team dispatches (bars). They use persisted
aggregates returned by the report service, update when a report is generated, and
show labels, legends, and percentages calculated from each selected chart series,
plus empty states when the selected scope has no matching totals. The team chart
retains its unavailable-data message when response-team storage is not available.
Charts render as responsive inline SVG using the shared chart and status tokens;
no chart package or sample data is added. The report chart grid collapses from
two columns to one on narrow screens. The Incident Details table uses the shared
admin record table styling and supports the standard 10/25/50 row pagination.
Its existing report search matches incident ID, reporter, category, and barangay
(as well as the other supported report keyword fields). Reported date, category,
status, and severity headers sort within the selected report scope; sort links
retain report and filter parameters. Changing page size retains multi-select
filters, and each row's View action uses the existing `admin.incidents.show`
route.
Advanced filter controls keep equal widths and fit the configuration card at
desktop sizes, then collapse to two or one columns on smaller screens. Date
controls keep the native picker and display selected values as `YYYY-MM-DD`;
period guidance updates when the reporting period changes. Configuration
actions share the existing button height and spacing, and stack on narrow
screens.

`GET /admin/reports/export` uses the same generated report parameters as the
page, including its validated period and applied advanced filters, independent
of table pagination. The `format` query parameter accepts `csv`, `xlsx`, or
`pdf`; an omitted format preserves CSV as the default. CSV retains its report
summary and all matching incident rows. Excel creates a branded Summary sheet
with report metrics, distributions, trend data bars, and a ResQLink logo, plus
an Incident Records sheet with the eight report fields, filters, freeze panes,
formatted dates, alternating rows, and status/severity conditional formatting.
PDF includes the ResQLink logo, generated timestamp, period and filters, KPI
summary, six vector visualizations, and paginated incident detail rows. These
exporters reuse persisted report aggregates and the same incident query. XLSX
uses PHP `ZipArchive`, matching the existing workbook writer, and PDF uses a
small report-specific vector writer; no Composer package is added. Both report
routes inherit the `auth` and `role:admin` middleware from the admin route group.

The Reports page also offers browser printing. Its print stylesheet keeps the
current report title, period, filters, KPIs, charts, and visible incident table
while hiding the dashboard navigation, report controls, pagination, and action
buttons. It uses the current report page and does not alter report data.

The response-team summary requires the `response_teams` table and the
`incident_histories.response_team_id` column. If either is missing, the report
page still renders and explains that pending database migrations are needed;
other report summaries remain available. Once the response-team migrations are
applied, the chart reports dispatch counts or its normal no-dispatches state.

## Task 4 implementation-step mapping

1. Reviewed incident reporter/volunteer, status, and history relationships.
2. Reused the existing role-protected `admin.incidents.*` and
   `admin.reports.*` route names.
3. Added persisted incident and reporter-field search, category/status filters,
   15-row pagination, and no-results feedback.
4. Kept detail pages read-only; completed and historical incidents remain
   available, with actor/status history where present.
5. Defined daily, Monday-based weekly, monthly, quarterly, yearly, and custom
   date behavior using Asia/Manila with an exclusive query end boundary.
6. Calculated totals, category/barangay/status/severity distributions, response
   intervals, response-team dispatch counts, and period-grouped frequency from
   persisted data.
7. Added zero-filled date frequency and an explicit empty-period message.
8. Added persisted advanced filters, incident details pagination, and CSV export.
9. Kept the report available when optional response-team schema is missing.
10. Kept Task 2/3 data contracts unchanged and documented routes, reports, and
   permissions here.
11. Added report type selection, six period choices, and Asia/Manila date range
    validation while retaining legacy `date` URLs.
