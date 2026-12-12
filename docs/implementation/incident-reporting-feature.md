# TASK2 — Incident Reporting and Severity Feature

**Assigned owner:** Adriane

## Scope

Task 2 provides incident submission for verified, active volunteers and
authenticated, active admins. Admin submissions are attributed to the admin
reporting them and are not linked to a volunteer. Mobile screens and dispatcher
status controls remain outside this feature.

## Endpoint

`POST /api/incidents`

The API endpoint requires a Sanctum bearer token with the
`incidents:create` ability. The authenticated account must be an active,
verified volunteer and must have replaced any temporary password. Web incident
submission continues to use the existing Laravel session flow.

## Volunteer web flow

Verified active volunteers can also sign in through the web application. After
login they are redirected to `/volunteer/dashboard` and can submit the same
incident structure through `/volunteer/incidents/create`. The web form posts to
`/volunteer/incidents` and uses the shared `StoreIncidentRequest` validation and
`IncidentSubmissionService`, so API and web submissions produce the same stored
incident data, severity, timestamp, and `Reported` status.
The volunteer incident list uses the shared 10/25/50 pagination controls and
preserves the selected page size when navigating pages. Clicking a report row
opens the report details page (see below); the row's Edit button opens the
edit form directly. The details page also has an Edit report button.
The required incident Category and Barangay fields use the shared dropdown
component with consistent hover styling and inline required-field validation.
Barangay search options come from the local map dataset, and map selection
continues to synchronize the form value.

## TASK2 — Admin incident reporting

**Assigned owner:** Adriane

Active admins can use the Admin Incident Records page or its sidebar to open
the shared incident form at `/admin/incidents/create`. The form uses the same
validation, map, attachments, severity calculation, notifications, and initial
status history as volunteer submissions. Admin-submitted records set
`reported_by` to the authenticated admin and leave `volunteer_id` empty; they
do not impersonate a volunteer. Existing admin incident records remain
read-only.

## TASK2 — Optional incident photo capture

**Assigned owner:** Adriane

The volunteer incident form lets a verified volunteer optionally take a photo
or record a video with the device camera, or choose a JPEG/PNG photo or an
MP4/MOV/WEBM video from the gallery. On phones and tablets the camera control
uses the device's rear-camera capture. On supported desktop browsers it opens an
in-page webcam dialog that can capture a photo or record a video; if camera
access is unavailable or denied, the form falls back to choosing a file. A local
preview can be removed or retaken before submission.

Large images are resized in the browser to reduce upload failures on servers
with small PHP upload limits. The existing `StoreIncidentRequest` still
validates the image, and `IncidentSubmissionService` stores it with the
incident on Laravel's private local disk. The existing multi-file photo/video
evidence field remains available for additional attachments, up to five files
at 25 MB each. PHP must allow `upload_max_filesize=25M` and
`post_max_size=150M`; otherwise a large POST is rejected before Laravel
validation runs. Before submission, the form checks attachment count and size,
shows which files exceed the limit, and disables Submit until the volunteer
chooses replacement files or clears the selection. Laravel keeps the matching
server-side validation. Local setup instructions identify where to set these
PHP limits. Camera access in desktop browsers requires HTTPS or a trusted local
origin such as `localhost`.

After a successful web submission the volunteer is redirected back to the
create form with a `success` flash (`Incident INC-0001 was submitted successfully.`)
that renders as a single auto-dismissing `x-toast`. This toast is the only
submission confirmation; the inline banner was removed. Validation
errors from `StoreIncidentRequest` also render as error toasts.

### Incident photo or video (camera capture)

The web form (`multipart/form-data`) has an optional "Photo or video of the
incident" field (`volunteer/incidents/partials/photo-field.blade.php`),
submitted as `photo`. It accepts a JPEG/PNG photo or an MP4/MOV/WEBM video, up
to 25 MB:

- **Take photo or video** opens the device's rear camera directly on phones and
  tablets (`<input type="file" capture="environment">` accepting images and
  videos), where the camera app lets the volunteer take a photo or record a
  video. Some Android browsers open the photo camera only; the volunteer can
  then use **Choose from gallery** for a video recorded in the camera app.
- On laptops and desktops, whose browsers ignore `capture`, **Take photo or
  video** opens an in-page webcam window with **Capture photo**, **Record
  video** and **Cancel** (`resources/js/volunteer-incident-webcam.js`, using
  `getUserMedia` and `MediaRecorder`). **Record video** becomes **Stop
  recording** and shows the elapsed time; recording stops by itself after
  1 minute so the file stays under 25 MB. The video is saved as WEBM (or MP4 in
  Safari), with sound if the microphone is allowed. **Record video** is hidden
  in browsers without `MediaRecorder`. The webcam is switched off when the
  window closes. If no camera exists or access is denied, the form falls back
  to the file picker and says why. Browsers allow webcam access only on HTTPS,
  or on `http://localhost` / `http://127.0.0.1` during development, so
  production needs HTTPS.
- **Choose from gallery** picks an existing photo or video; it is copied into
  the submitted `photo` input, so one file is always sent.
- A preview (image, or a playable video) with **Retake** and **Remove** is
  shown before submitting. Videos over 25 MB or other file types are refused
  with a message before upload.
- **Additional photos or videos** (`media[]`) is hidden until the first photo
  or video is added, so a first upload only shows **Take photo or video** and
  **Choose from gallery**. Removing the first file hides it again unless files
  were already picked there (those are kept). It is shown straight away if it
  has a validation error. Edit Incident works the same way when the report has
  no attachments yet; when it already has some, the field is always shown.
- PHP's upload limits must allow these files: `upload_max_filesize = 25M` and
  `post_max_size = 130M` (up to 5 files plus the photo). See the root
  `README.md`; `backend/public/.user.ini` and `backend/public/.htaccess` set the
  same limits on PHP-FPM and Apache hosts. With lower limits, PHP drops larger
  files and the upload fails.
- The "Photo or video of the incident" and "Additional photos or videos" headings are
  plain text, not `<label>`s, so clicking a heading does not open the camera or
  file picker; only the buttons and the file input do. Screen readers still
  read each heading as the field's name (`aria-labelledby`).
- **Additional photos or videos** uses a styled **Choose files** button (same
  look as **Take photo or video**) instead of the browser's file box
  (`resources/views/volunteer/incidents/partials/media-field.blade.php`, shared
  by Submit, Edit and the Admin form). The chosen file names show next to it
  with a **Clear** button (`resources/js/volunteer-media-picker.js`).
- `resources/js/volunteer-incident-photo.js` resizes large photos in the browser
  (longest side 1,920 px, JPEG, target about 1.5 MB). Phone camera photos are
  often 3–10 MB, and PHP's default `upload_max_filesize` is 2 MB. Videos are
  sent unchanged.
- The photo, and any additional photos or videos from the `media[]` field, are
  stored on the private `local` disk by `IncidentPhotoService` (called from
  `IncidentSubmissionService`), which also records `media_type` (`image` or
  `video`). They appear on the Dispatcher incident page
  (`dispatcher/incidents/partials/media-and-map.blade.php`), on the Admin
  incident page (`<x-incident-photo-card>`), and through the protected
  Dispatcher/Admin photo routes.
- Browsers do not keep a selected file after a validation error, so the
  volunteer must take the photo or video again if the form is returned with
  errors.
- Coverage: `tests/Feature/VolunteerIncidentPhotoTest.php` (written, not yet
  executed).

### Video size limits and streaming (2026-12-11)

Limits keep reports light. They are defined once per side and must stay in
step: `resources/js/incident-media-limits.js` (browser) and
`App\Http\Requests\Concerns\LimitsIncidentMedia` plus the request rules
(server).

| Limit | Value | Enforced in |
| --- | --- | --- |
| Per photo | 25 MB (photos are resized to about 1.5 MB first) | Request rules (`max:25600`), photo field, media picker |
| Per video | **3 seconds minimum, 15 MB maximum** | 15 MB: `LimitsIncidentMedia`, photo field, media picker. 3 s: photo field, media picker, webcam recorder (browser only) |
| Videos per report | 2 (photo/video field + extra media, counting saved ones on Edit) | `LimitsIncidentMedia`, `volunteer-incident-attachments.js` |
| Total per report | 100 MB (counting saved attachments on Edit) | `LimitsIncidentMedia`, `volunteer-incident-attachments.js` |
| Laptop webcam recording | 720p at 2.5 Mbps; stops automatically at **30 s or 14 MB** (just under 15 MB, since the last 1-second chunk can overshoot); Stop is refused before 3 s | `volunteer-incident-webcam.js` |

- Why 15 MB: phone cameras record about 60 MB per minute at 1080p (HEVC) and
  40–60 MB at 720p, so 15 MB is about 12–15 seconds of video — enough to show a
  scene, about 2 minutes to upload on a weak 1 Mbps connection, and light to
  store when there are many reports.
- Why 3 seconds minimum: refuses accidental half-second clips. The server
  cannot read video length (no `ffprobe`/ffmpeg installed), so this is checked
  in the browser only; installing ffmpeg would allow a server-side check. Phone videos come from the phone's own camera app, so their length
  cannot be capped while recording; the 25 MB check explains how to retake a
  shorter clip.
- The webcam shows "● Recording 0:12 / 0:30 · 3.6 MB / 14.0 MB" and, after an
  automatic stop, "Recording stopped automatically at the 30-second limit" or
  "... at the 14.0 MB video limit". Pressing Stop before 3 seconds shows "Keep
  recording: videos must be at least 3 seconds" and recording continues.
- Camera window layout: on screens up to 600px wide it is a full-screen sheet
  with a large preview, **Capture photo** full width on top and **Cancel |
  Record video** below. While recording, Capture photo is hidden and **Stop
  recording** becomes the primary button, so only **Cancel | Stop recording**
  show. The size limit covers browsers that ignore
  the bitrate hint (Safari records at about 10 Mbps).
- Submit is disabled with a message while a limit is exceeded; the server
  rejects the same cases with a `media` error.
- **Streaming:** photos and videos are sent by `App\Http\Responses\IncidentMediaResponse`
  with HTTP Range support (206 Partial Content), so players load only the
  metadata and the part being watched, can seek, and play in Safari on iPhone
  and iPad (which requires Range). Responses are `Cache-Control: private,
  max-age=3600`. Downloads still use the download routes.
- `public/.user.ini` / `.htaccess` allow 25 MB per file and 130 MB per request
  (100 MB of attachments plus form fields).

### Report details page

`GET /volunteer/incidents/{incident}` (`volunteer.incidents.show`,
`volunteer/incidents/show.blade.php`) shows one of the volunteer's own reports,
read-only, in the same two-column layout as the Dispatcher incident page:

- **Report details:** status and preliminary severity badges, category,
  barangay, nearest landmark, affected persons, coordinates, impact radius, and
  reported time.
- **Notes:** the volunteer's notes, or "No notes were added to this report."
- **Progress:** Reported → Received → Dispatched → Completed, with the time of
  each step reached (`reported_at`, `received_at`, `dispatched_at`,
  `completed_at`) and "Pending" for later steps. Dispatcher notes are not shown.
- **Photos and videos:** the same side-by-side tiles as on Edit Incident; clicking
  one opens the same viewer modal.
- **Buttons:** Back to reports and Edit report. Edit Incident's back button
  returns to this page, and saving an edit redirects here with the
  "Incident report updated successfully." message.
- Only the volunteer who reported the incident can open it; other users get 403.

### Incident photos and videos on Edit Incident

- **Existing attachments, read-only:** if the incident has photos or videos,
  the Edit Incident page (`/volunteer/incidents/{incident}/edit`) lists them in
  the same place as the photo field on Submit Incident (after the location
  note, before the add-media field and Notes), using
  `volunteer/incidents/partials/photo-existing.blade.php`. They are shown as
  equal-size tiles side by side, with the whole photo visible (not cropped).
  Video tiles show their first frame with a ▶ icon. Clicking any tile opens it
  in a viewer modal on the same page, not a new tab
  (`resources/js/volunteer-media-viewer.js`): photos full size, videos with
  player controls, with the file name underneath. A white round ✕ button sits
  on the photo or video's top-right corner (Esc or clicking the dark area also
  closes it). With more than one attachment there are white round ‹ › arrow
  buttons on each side (they turn rosewood on hover), arrow keys, an "N of M"
  counter, and a row of dots under the file name (the current one filled;
  clicking a dot jumps to that attachment). There is no Download button on the volunteer
  side. They are served by
  `VolunteerIncidentPhotoController` through
  `GET /volunteer/incidents/{incident}/photos/{photo}`
  (`volunteer.incidents.photo.show`). Only the volunteer who reported the
  incident can load them; other users get 403.
- **Camera photo or video when there is none:** if the incident has no
  attachments, the Edit form shows the same photo or video field as the Submit
  form. `UpdateIncidentRequest`
  rejects a `photo` upload when the incident already has an attachment ("This
  incident already has a photo.").
- **Additional photos or videos:** the Edit form has the same "Additional
  photos or videos" field as Submit Incident (`media[]`, up to 5 files per
  update; JPG, PNG, WEBP, MP4, MOV or WEBM; 25 MB each). It is always shown
  when the report already has attachments; otherwise it appears after the
  first photo or video is added. New files are added next to the existing ones.
- **No replacing or deleting:** the update only ever adds files, so the
  evidence dispatchers already reviewed is never overwritten.
- The Edit form keeps latitude and longitude read-only; the location is changed
  by moving the pin.

Development testing requires an active volunteer user with a related
`volunteer_profiles.verification_status` value of `verified`.

The request must be authenticated as an active user with the `volunteer` role
and a related `volunteer_profiles` record whose `verification_status` is
`verified`. Inactive, unverified, or non-volunteer users are rejected.
The endpoint accepts JSON or form data with:

| Field | Required | Rules |
| --- | --- | --- |
| `category` | Yes | `Flood`, `Earthquake`, `Landslide`, or `Fire` |
| `barangay` | Yes | Text, maximum 100 characters |
| `nearest_landmark` | Yes | Text, maximum 255 characters |
| `affected_population` | Yes | Integer from 0 to 1,000,000 |
| `latitude` | Yes | Numeric value from -90 to 90 |
| `longitude` | Yes | Numeric value from -180 to 180 |
| `impact_radius` | Yes | Positive numeric value, maximum 100,000 metres |
| `notes` | No | Text, maximum 5,000 characters |
| `photo` | No | JPEG or PNG photo, or MP4, WebM or QuickTime video, maximum 25 MB (multipart upload) |
| `media[]` | No | Up to 5 JPEG, PNG or WEBP images or MP4, WebM or QuickTime videos, maximum 25 MB each (multipart upload) |

The authenticated volunteer is assigned automatically; clients cannot choose a
different reporter.

## Stored workflow values

Accepted reports receive `Reported` status and an automatic `reported_at`
timestamp. Reference IDs for the selected category, severity, and `Reported`
status are also stored when the reference rows are seeded. The response
includes the incident identifier, submitted location, impact radius, and
preliminary severity.

Severity is calculated by `IncidentSeverityService` using both affected
population and impact radius. The current scoring thresholds are:

- Population: 0–9 = 0, 10–49 = 2, 50–99 = 3, 100+ = 4.
- Radius in metres: below 100 = 0, 100–499 = 2, 500–999 = 3, 1,000+ = 4.
- Total score: 0–1 Low, 2–3 Moderate, 4–5 High, 6+ Critical.

This classification is preliminary decision support only. It does not replace
dispatcher judgment or an official emergency assessment.

## Map contract

The incident record stores latitude, longitude, and impact radius independently
of map rendering. The approved fallback for this backend task is a local
MapLibre basemap served by the local TileServer process, with application-owned
GeoJSON overlays under the documented `public/maps/` path. Remote tile URLs,
CDNs, geocoding services, and
external map APIs are not permitted.

## Requirement mapping

- `TASK2-001`–`TASK2-005`: `StoreIncidentRequest` and API incident controller.
- `TASK2-006`–`TASK2-007`: `IncidentSeverityService` and this document.
- `TASK2-008`: API controller assigns `Reported` and `reported_at`.
- `TASK2-011`: Volunteer photo capture assets, `StoreIncidentRequest`, and
  `IncidentSubmissionService`.

## TASK2 volunteer map behavior

The volunteer map uses the bundled Cebu City barangay GeoJSON for local
barangay search and selection. Selecting a barangay navigates to its boundary,
briefly highlights it, and synchronizes the form field. Dropping or dragging an
incident pin resolves the containing barangay into that field. The impact
radius is hidden while the pin is being dragged and is rendered again after the
pin is released.

The nearest-landmark field is also populated from the local landmark dataset.
After pin placement, its searchable options are limited to landmarks contained
by the selected barangay polygon, with the closest available landmark selected.
The selected landmark is emphasized on the map with a red highlight.

## TASK2-009 volunteer dashboard analytics

The volunteer dashboard summarizes only incidents linked to the authenticated
volunteer through `volunteer_id` or `reported_by`. It displays total, open, and
completed report counts, a six-month trend, category distribution, and the five
most recent reports. Records without `reported_at` use their creation timestamp
for the trend and recent-report date. The dashboard uses the existing local
ResQLink palette and responsive layout. Existing databases missing
`incidents.reported_by` must run `php artisan migrate` from `backend/`; the
compatibility migration adds the nullable column without changing incident
records.

## TASK2-010 — Map-independent volunteer submission

**Assigned owner:** Adriane

The volunteer incident form remains submittable when the map or its JavaScript
is unavailable. Volunteers can enter latitude, longitude, and impact radius
manually; placing a map pin and moving the radius slider continue to fill those
fields automatically. The server validates the same required location fields
for either entry method.

The sync also works the other way (`resources/js/volunteer-map-pin.js`):

- Typing a latitude and longitude moves the pin, recenters the map, and fills
  the barangay and nearest landmark, the same as placing the pin. The map
  updates half a second after typing stops.
- Typing an impact radius redraws the circle and moves the slider. The slider
  covers 100–3,000 m; a typed value outside that range is kept in the field and
  drawn on the map, and the slider stops at its nearest end.
- On page load, saved coordinates (Edit Incident, or a form returned with
  errors) appear as a pin, and the saved radius is kept rather than reset to
  the slider's 300 m default.
- The Barangay field is the shared searchable dropdown. Its options are filled
  from the local barangay GeoJSON as soon as it loads, and the pin and map
  search set its value through `resources/js/volunteer-barangay-dropdown.js`.

## Volunteer form labels and buttons

- The `notes` field is labelled **Notes** on every form. On the volunteer
  Submit Incident and Edit Incident pages its placeholder reads "Describe the
  situation and anything dispatchers should know before they respond". The
  shared `incidents/partials/submission-form` takes an optional
  `notesPlaceholder`, so the Admin incident form keeps its own placeholder.
  (Changed 2026-12-04; the field was briefly labelled "Situation".)
- Field order at the end of the incident forms (Submit Incident, Edit Incident,
  and the Admin incident form, which shares the Submit form): photo (or the
  existing attachments on Edit), then additional photos or videos, then Notes,
  then the submit button. Photo fields stay together and Notes comes last.
- Report times on volunteer pages (Reports list "Reported at" column, the
  dashboard's recent reports, and the Edit Incident subtitle) use the same
  format as the Dispatcher pages: Manila time, `M d, Y, h:i A` (for example
  "Dec 04, 2026, 03:15 PM"), taken from `reported_at` or, if empty, `created_at`.
- Confirmation modals (`resources/js/volunteer-confirm.js`, a native
  `<dialog>`) on Submit Incident, Edit Incident and the shared Admin form:
  - **Submit / Update:** after the form passes the required-field checks, a
    modal shows a summary (category, barangay, nearest landmark, affected
    persons, impact radius, number of new photos or videos) with Cancel and
    "Yes, submit" / "Yes, update". Update also warns that added photos or
    videos cannot be removed later.
  - **Leave with unsaved changes:** once anything in the form changes, clicking
    a link that leaves the page (Back, sidebar, header) asks "Leave without
    saving?" with Stay / Leave page. Reloading or closing the tab uses the
    browser's own prompt.
  - **Remove selected photo or video:** the preview's Remove button asks before
    clearing the photo or video; additional files picked are kept.
  - Esc or clicking outside the modal cancels.
- Buttons on volunteer pages use the standard `.button` size (primary or
  `secondary`), without the compact `dispatcher-view-button` style, so they
  share one height, font size and padding. Buttons inside table rows keep the
  app-wide compact table size.
