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

### Dashboard: team dispatch frequency

The Admin dashboard has a "Team dispatch frequency" card
(`admin/partials/team-dispatch-frequency.blade.php`, data from
`TeamDispatchFrequencyService`). For the last 30 days it lists every team,
most-dispatched first, with a bar for its dispatch count. Each row also shows
the team lead, the average dispatches per week, the all-time total, when the
team was last dispatched, and whether it is **On a call** (dispatched to an
incident that is not completed), **Available**, or **Inactive**. Cancelled
dispatches are not counted. Added 2026-11-27 at the team's request.

### Detail view

`GET /admin/incidents/{incident}` shows a read-only record-state badge, the
reporter (falling back to the `volunteer` relationship when `reported_by` is
absent), category, barangay, landmark, affected persons, coordinates, impact
radius, severity, status, reported time with timezone, notes, and the status
history with the dispatcher and timestamp for each change. Missing history
displays an explicit empty state.

The detail view also shows the read-only "Dispatched Teams" card: each team
sent to the incident, its lead, who dispatched it and when, and any
cancellation with its reason. Admin can view this data but cannot dispatch or
cancel (2026-11-27 feedback item 13).

Affected persons and landmark read `affected_population`/`nearest_landmark`
first and fall back to the legacy `persons_count`/`landmark` columns, matching
the dispatcher views so both workspaces display identical values.

## Reports

`GET /admin/reports` accepts `period=daily|weekly|monthly` and an optional
`date=YYYY-MM-DD`. Invalid values are rejected by validation. The date selects
the day, the week containing that date, or the month containing that date; it
defaults to today in `config('app.timezone')`.
The incident category/status filters and report-period selector use the shared
dropdown component so their option hover behavior matches the other roles.
Dropdown selections apply immediately; incident search applies only when Enter
is pressed. On Reports, the period selector applies immediately, while the date
field is applied with Generate Report.

Report data is built by `app/Services/AdminIncidentReportService.php`. Windows
use the configured application timezone (currently `UTC`) and include their
start but exclude their end:

| Period | Window |
| --- | --- |
| `daily` | Midnight to the next midnight |
| `weekly` | Monday midnight to the following Monday midnight |
| `monthly` | First day of the month to the first day of the next month |

The page displays the timezone and window boundaries. Queries use
`reported_at`, falling back to `created_at` for legacy incidents where
`reported_at` is null, so results respect the selected period (`TASK4-009`).

### Reported statistics

- **Total incidents** in the period.
- **Status summary cards** — one card per workflow status, labelled
  `Active — Reported`, `Active — Received`, `Active — Dispatched`, and
  `Archived — Completed`.
- **Days with incidents** — the number of dates in the window with at least
  one incident.
- **Distribution by category** — grouped counts with proportional bars.
- **Distribution by barangay** — grouped counts.
- **Distribution by status** — grouped counts with proportional bars.
- **Frequency by date** — one row per date in the window, including dates with
  zero incidents.
- **Dispatches by team** — one row per team (including teams with no
  dispatches): team lead, members, active and cancelled dispatches, incidents,
  completed incidents, and average minutes from report to dispatch, counted by
  `dispatched_at` within the period. Built by `TeamDispatchReportService`
  (2026-11-27 feedback item 14).

Blank category, barangay, or status values are grouped as `Unknown`. Status
bars use the shared `--status-*` tokens and category bars use the `--chart-1`
to `--chart-5` series from `public/css/resqlink-tokens.css`, so report bars,
record badges, and dispatcher map markers read consistently.

### Empty periods

A period with no incidents shows a total of `0`, zeroed status cards, zero
frequency for each date, and the explicit empty state "No incident data in
this period. All totals are zero." rather than misleading totals.

## Automated coverage

`backend/tests/Feature/AdminRecordsAndReportsTest.php` covers search across
incident fields and reporter identity, the nearest-landmark field, category
and status filtering, pagination with preserved filters, the archived and
active record scopes and their counts, read-only detail with status history
and no dispatcher controls, daily/weekly/monthly window boundaries, the
`created_at` fallback, report summary cards, empty periods, and denial of
every record and report route to dispatchers and volunteers.
