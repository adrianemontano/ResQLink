# Task 2 — Incident Reporting and Severity Assessment

## Seeder Credentials — Read First

The current `DatabaseSeeder` creates the roles and development accounts below:

| Role | Username | Email | Password |
| --- | --- | --- | --- |
| Admin | `admin` | `admin@resqlink.local` | `Admin@12345` |
| Dispatcher | `Angela` | `a@gmail.com` | `admin123` |
| Volunteer | `volunteer` | `volunteer@resqlink.local` | `Volunteer@12345` |

The seeded volunteer is active and verified, so they can log in through the web
and submit incident reports. These are development credentials only.

**Assigned owner:** Adriane
**Primary system user:** Volunteer submits; system validates and classifies  
**Platform:** Laravel backend, MySQL, and the currently supported web interface  
**Priority:** Must

## Local map requirement

Incident location selection and visualization must be designed for a local,
offline-capable map. Use MapLibre with locally stored JavaScript, CSS, and map
tile/data assets. Do not use any remote tile URL, CDN,
geocoding service, or external map API. The incident record must still store
latitude, longitude, and impact radius when the application has no internet
connection.

The implementation plan must identify the local tile/data source and its
storage path before development. If a full local basemap is not available,
provide a local coordinate grid or locally packaged basemap fallback rather
than silently requiring internet access.

## Required pages and visibility

Mobile screens are excluded from this four-task plan. The current Laravel web
application includes a volunteer incident-submission page backed by the same
validation and submission service as the API. Expo React Native screens remain outside
the current repository.

| Page or UI location | Required content |
| --- | --- |
| Incident submission page/API contract | Category, barangay, nearest landmark, estimated affected persons, local map coordinates, impact radius, optional notes, and Submit Incident action |
| Submission validation area | Field-level errors, invalid-location/radius errors, and inactive-account message |
| Submission success state | Incident identifier, reported timestamp, initial `Reported` status, and preliminary severity |
| Volunteer dashboard | The signed-in volunteer's total, open, and completed reports; six-month reporting trend; category mix; and recent reports |
| Dispatcher Incident Management page | Newly submitted incident appears in the incident table used by Task 3 |
| Dispatcher Incident Details panel | Submitted fields, map location, impact radius, severity, and status are available to the details view |

The volunteer web form's required Category and Barangay fields use the shared
dropdown component, with consistent hover styling and inline required-field
validation. Barangay search options come from the local map dataset, and map
selection continues to synchronize the form value.

The `resqgroup.html` reference places the resulting incident data in the
Dispatcher `Incidents` tab, `Incident Map` tab, and right-side `Incident Details`
panel. Do not add the prototype's mobile view to this plan.

## System requirements covered

- Incident Alert Summary.
- GPS location capture.
- Preliminary Incident Severity Assessment.
- Incident data storage and validation.
- Laravel business logic, REST API, MySQL, and GeoJSON/MapLibre-compatible map data.

## Scope

The owner will implement the central incident record and the server-side
operation that accepts a complete incident report. Mobile application screens
and mobile integration are explicitly outside this plan. The implementation
must still expose clean backend operations for an approved client or existing
web workflow to submit incident data.

## Functional requirements

- `TASK2-001` A verified volunteer can submit an incident report containing
  category, barangay, nearest landmark, estimated affected persons, latitude,
  longitude, impact radius, and optional notes.
- `TASK2-002` Category is restricted to Flood, Earthquake, Landslide, or Fire.
- `TASK2-003` Latitude, longitude, impact radius, and reported timestamp are
  stored with the incident.
- `TASK2-004` The report is associated with the authenticated volunteer.
- `TASK2-005` Required fields are validated and invalid submissions are rejected
  with useful errors.
- `TASK2-006` The system calculates Low, Moderate, High, or Critical severity
  from estimated affected persons and impact radius.
- `TASK2-007` Severity is preliminary decision support and does not replace
  dispatcher judgment or official emergency assessment.
- `TASK2-008` A newly accepted incident receives the `Reported` workflow status.
- `TASK2-009` The volunteer dashboard presents analytics and recent reports scoped to the signed-in volunteer.
- `TASK2-011` A verified volunteer can optionally capture or select an incident
  photo; the browser previews and resizes large images before upload.

## Expected implementation outputs

- `Incident` model, migration, relationships, factory, and seed data as needed.
- `StoreIncidentRequest` or equivalent validation request.
- Incident domain service/action for severity classification.
- Incident controller/API endpoints and authorization policy.
- Consistent JSON or web responses for success, validation, unauthorized, and
  not-found cases.

## Dependencies and handoff

Depends on Task 1 for authenticated volunteer identity and roles. Coordinate
incident fields and severity thresholds with the database and dispatcher task
owners. Dispatcher queue screens and mobile screens remain outside TASK2.

## Acceptance criteria

The feature is complete when:

- An authenticated, active volunteer can submit a complete incident report.
- The system rejects missing fields, invalid categories, invalid coordinates,
  and invalid radius values.
- The stored record contains the required incident data and reporting volunteer.
- A reported timestamp and `Reported` status are assigned automatically.
- Severity is consistently calculated as Low, Moderate, High, or Critical.
- The incident can be retrieved in a format usable by the dispatcher map and
  details view.
- The volunteer dashboard shows only that volunteer's report totals, status
  totals, recent reports, category breakdown, and six-month reporting trend.
- A volunteer can submit an optional JPEG/PNG photo with an incident; the photo
  is validated and stored privately with that incident.
- Unauthorized users cannot submit incidents.
- The requirement-to-code mapping and severity rules are documented.

## Task folder label

This document belongs to **Task 2 — Incident Reporting and Severity Assessment**.

## Frontend/backend split

The same requirement may require both a client form and server-side behavior.
The split below states the concrete responsibility of each layer; no
requirements are added.

- **`TASK2-001`** A verified volunteer can submit a complete incident report.
  - Frontend: Provide the complete incident form and submit action.
  - Backend: Accept reports only from authenticated, verified volunteers.
- **`TASK2-002`** Categories are limited to Flood, Earthquake, Landslide, and Fire.
  - Frontend: Present only the four allowed choices.
  - Backend: Validate and reject unsupported categories.
- **`TASK2-003`** An incident stores a local location and impact radius.
  - Frontend: Provide latitude, longitude, and radius inputs with validation.
  - Backend: Validate ranges and persist coordinates, radius, and timestamp.
- **`TASK2-004`** Each report is submitted under the authenticated volunteer session.
  - Frontend: Submit through the authenticated volunteer flow.
  - Backend: Associate the incident with the authenticated volunteer.
- **`TASK2-005`** Invalid or incomplete incident data produces useful errors.
  - Frontend: Display field, location, radius, and inactive-account errors.
  - Backend: Reject invalid submissions with safe validation responses.
- **`TASK2-006`** The system calculates preliminary severity as Low, Moderate, High, or Critical.
  - Frontend: Display the returned preliminary severity.
  - Backend: Calculate and return only the four supported values.
- **`TASK2-007`** Severity is preliminary decision support, not an official assessment.
  - Frontend: Label severity as preliminary decision support.
  - Backend: Keep it separate from dispatcher or official assessments.
- **`TASK2-008`** An accepted incident receives an identifier, timestamp, and initial `Reported` status.
  - Frontend: Display the identifier, timestamp, and status.
  - Backend: Generate the identifier, persist the timestamp, and assign `Reported`.
- **`TASK2-011`** A volunteer can optionally attach an incident photo.
  - Frontend: Offer camera/gallery selection, a removable preview, and
    client-side resizing for large images.
  - Backend: Validate the uploaded image and store it with the incident on the
    private local disk.
