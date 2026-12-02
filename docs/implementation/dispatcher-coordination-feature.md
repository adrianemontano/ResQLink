# TASK3 — Dispatcher Incident Coordination

**Assigned owner:** Angela

## Implemented workflow

Dispatcher routes are protected by authentication and the `dispatcher` role.
The incident queue lists the newest reports first (changed 2026-11-27 from
severity-first ordering; severity remains visible on each row), with category, status, and a searchable barangay selector.
The selector uses the barangay names from the local Cebu City map dataset, so
the incident list can be filtered by an existing mapped barangay. Dispatchers
can open a full incident summary and update status only through `Reported`,
`Received`, `Dispatched`, and `Completed`, one step forward at a time.

If a dispatcher picks a status that skips a step (for example `Reported` to
`Completed`), the incident is not changed and the TASK3 Update Status form
reloads with an inline message naming the allowed next status, such as
"Reported incidents can only move to Received next." Completed incidents show
"Completed incidents can no longer change status." The typed history note is
kept. The dropdown still lists all four statuses; limiting it to allowed
transitions is pending PM approval.

Each accepted status change stores the acting dispatcher, timestamp, status
reference, and optional note in `incident_histories`. Completed incidents remain
available in the queue and map for historical review.

The map is intentionally read-only. Dispatchers inspect incident locations and
open details from markers; incident creation remains in the volunteer reporting
workflow, so clicking an empty map area does not open a save modal.

The compatibility migration
`2026_08_25_000000_add_severity_to_incidents_table.php` ensures the denormalized
`incidents.severity` value used for queue ordering is present alongside
`severity_id`.

The dispatcher dashboard resolves workflow labels through the normalized
`incident_statuses` table and `incidents.status_id`; it does not require the
legacy `incidents.status` column. This keeps dashboard counters and queue
queries compatible with the current incident schema.

## Map source
 
The dispatcher and volunteer maps share MapLibre, the configured local
TileServer GL style, and reusable local-map helpers bundled through Vite. The
dispatcher overlays `cebu-city-barangays.geojson`,
`cebu-city-osm-roads.geojson`, `cebu-city-osm-landmarks.geojson`, and
`cebu-city-osm-emergency-facilities.geojson` from `public/maps/`.

Dispatcher incidents are no longer read from the demonstration
`public/maps/incidents.geojson` file. The authenticated
`GET /dispatcher/map/incidents` route creates GeoJSON from current database
records that have coordinates. Status-colored markers, impact-radius polygons,
popup summaries, and incident-detail links use that feed. The incident-details
mini-map filters the same feed to the selected incident.

No remote tile URL, paid map API, API key, or geocoding service is required.
The configured local TileServer process must be running for the detailed
background style; application-owned GeoJSON overlays are served directly by
Laravel's public assets.

## Phase 2 interface consistency

Shared theme and widget styles now provide distinct Reported and Completed status
badges, consistent queue and detail-page action links, clearer filter spacing, and
responsive behavior for incident tables and detail layouts on small screens.

## November 2026 dispatcher enhancements

- Dispatcher queue/dashboard rows show the reporting volunteer and Asia/Manila
	report timestamp; details retain actor and timestamp for each status history row.
- Active dispatchers receive database notifications for new incidents. The web
	notification bell polls every 11 seconds, supports per-item/all read actions,
	toast alerts, and an optional local sound toggle.
- Dispatchers can edit only their own profile and password. User administration
	stays restricted to Admin routes.
- Dispatchers can manage their own profile and password from My Account.
	Dispatcher-specific reports have been removed; Admin reports remain available.
- Optional responder photos are stored on Laravel's private local disk and
	served through authenticated Dispatcher/Admin photo routes.
- Admin-created accounts and Admin password resets set `must_change_password`;
	the web middleware and mobile API gate access until the password is changed.
- Flutter uses expiring random bearer tokens stored as SHA-256 hashes in
	`mobile_access_tokens`. This first-party token implementation was used because
	Composer package downloads required an unavailable GitHub credential; review
	it before production use.

## Team dispatch (2026-11-27 feedback)

Source: `docs/tasks-2/pm-work/feedback-2026-11-27-checklist.md`, items 4 and
9–12.

- **Choosing a team.** Moving an incident from `Received` to `Dispatched` now
  requires a `team_id` (an active team) in the status confirmation dialog.
  `IncidentController::updateStatus` records the dispatch in the same
  transaction through `IncidentDispatchService`.
  Teams created by Admin (Admin → Teams) appear in this dropdown as soon as
  they are active. Each option shows the team's barangay and lead, and teams
  whose barangay matches the incident's barangay are listed first and marked
  "same barangay". An incident still moves one step at a time, so a
  `Reported` incident is marked `Received` before a team can be chosen.
- **Busy teams are hidden.** A team with an uncancelled dispatch to an incident
  that is not yet `Completed` does not appear in either team dropdown and is
  rejected by validation (`App\Rules\AvailableTeam`, `Team::availableForDispatch`).
  `IncidentDispatchService` re-checks availability under a row lock so two
  dispatchers cannot send the same team at once. The team becomes available
  again when that incident is completed or the dispatch is cancelled.
- **Dispatching another team.** While the incident is `Dispatched`, the
  "Dispatched Teams" card (`<x-incident-dispatches>`) sends additional teams
  through `IncidentDispatchController::store`. A team cannot be on two active
  dispatches for the same incident. Each additional dispatch adds a
  "Coordination" update to the incident history.
- **Cancelling.** Each active dispatch can be cancelled with a required reason
  (`IncidentDispatchController::cancel`). Cancelled rows stay visible. When the
  last active dispatch is cancelled, the incident returns to `Received` with a
  status-history entry, so a new team can be chosen. This rule is pending
  CCDRRMO confirmation (checklist item 7).
- **Incident list.** The Dispatcher incident list shows a "Teams" column with
  the active teams.
- **Notifications.** Read notifications in the bell have a "Mark as unread"
  button.

| Route name | Method and URL | Purpose |
| --- | --- | --- |
| `dispatcher.incidents.dispatches.store` | `POST /dispatcher/incidents/{incident}/dispatches` | Send another team |
| `dispatcher.incidents.dispatches.cancellation` | `PATCH /dispatcher/incidents/{incident}/dispatches/{dispatch}/cancellation` | Cancel a dispatch |
| `dispatcher.notifications.unread` | `POST /dispatcher/notifications/{notification}/unread` | Mark a notification unread |

Data: `incident_dispatches` (`incident_id`, `team_id`, `dispatched_by`,
`dispatched_at`, `notes`, `cancelled_at`, `cancelled_by`,
`cancellation_reason`), from migration
`2026_11_27_000001_create_incident_dispatches_table`. Coverage:
`tests/Feature/IncidentDispatchTest.php` (written, not yet executed).

## Verification setup

Run `php artisan migrate --seed` in `backend/` before testing. Create a
dispatcher account with the seeded admin account, then sign in as that
dispatcher to verify the protected routes and status workflow. For a direct
SQLite import of the two demo incidents, run the statements in
`backend/database/sample-data/incidents.sql` after migrations and reference
data seeding. The Laravel `SampleIncidentSeeder` remains the recommended
cross-database option.

Automated coverage is provided in
`tests/Feature/DispatcherIncidentCoordinationTest.php` and covers queue
filtering, details, map rendering, valid and invalid status transitions,
history persistence, completed visibility, and authorization. The focused
suite passes with 5 tests and 24 assertions; the full suite passes with 19
tests and 69 assertions.

## Recommended next enhancements

Manual browser acceptance was completed on 2026-09-09. The verified flow
included Dispatcher login, dashboard counters and queue, category filtering,
Clear, incident details, a Reported-to-Received status update with history,
local map layers, custom popup close behavior, and map status filters.

Recommended next enhancements:

1. Add dispatcher assignment and presence indicators so the response owner is
	visible separately from the dispatcher who changed status.
2. Add conflict handling for concurrent status updates.
3. Add admin archive/report integration so archived records have an explicit
	lifecycle state instead of relying only on Completed.
4. Add audit logging for failed authorization and invalid transition attempts.
