# TASK1 — User Access and Volunteer Management Feature

**Assigned owner:** Jassy

## Scope

Task 1 establishes the secure account, role, volunteer-verification, and
volunteer-document foundation used by the other tasks. It covers session
authentication, role-protected routes, admin user management, account
activation, volunteer verification, and private volunteer-document records.
Incident status and report logic are intentionally out of scope.

## Seeder data

`DatabaseSeeder` creates the `admin`, `dispatcher`, and `volunteer` roles and the
development accounts below. These credentials are development-only and can be
overridden with the matching `DEFAULT_ADMIN_*`, `DEFAULT_DISPATCHER_*`, and
`DEFAULT_VOLUNTEER_*` environment variables.

| Role | Username | Email | Password |
| --- | --- | --- | --- |
| Admin | `admin` | `admin@resqlink.local` | `Admin@12345` |
| Dispatcher | `Angela` | `a@gmail.com` | `admin123` |
| Volunteer | `volunteer` | `volunteer@resqlink.local` | `Volunteer@12345` |

The seeded volunteer is active and `verified` for development web login and
incident-reporting demonstrations. When an admin creates a volunteer, the related
`volunteer_profiles` row starts as `pending` and must be verified by an admin
before incident submission is allowed.

## Models and relationships

- `roles` 1—N `users` (`users.role_id` → `roles.id`).
- `users` 1—1 `volunteer_profiles` (`volunteer_profiles` primary key is `user_id`).
- `volunteer_profiles` 1—N `volunteer_documents`
  (`volunteer_documents.volunteer_profile_id` → `volunteer_profiles.user_id`,
  unique per `document_type`).
- `volunteer_documents.reviewed_by` → `users.id`.

Because `volunteer_profiles` uses `user_id` as its primary key,
`VolunteerProfile::documents()` and `VolunteerDocument::volunteerProfile()`
explicitly bind `volunteer_profile_id` ↔ `user_id`.

## Volunteer documents and private storage

Required types (`VolunteerDocument::TYPES`): `endorsement_letter`,
`barangay_clearance`, `certificate_of_residency`. Files are stored on the private
default disk under `volunteer-documents`; they are not exposed on the public
disk. The current upload action saves `file_path`, `original_filename`, and
server-detected `mime_type`. The model also represents review status, reviewer,
and review time. Admins can download and review documents; volunteer profile
verification is blocked until every required type has an approved review.
Rejecting a required document or uploading a new pending document returns a
verified profile to pending.
The Admin user list displays volunteer verification state, supports searching
by name, username, or email, and links volunteer rows directly to document
review. Clicking a user row or its Review action opens a View/Review page with
the Edit control in the page header; Save Changes and Cancel stay hidden until
Edit is selected. User details appear in four
full-width cards ordered Personal Information, Reset Password, Volunteer
Information & Verification, and Upload Document. The username is part of
Personal Information; admins enable editing there without disabling volunteer
verification or document actions. Each uploaded document has one View action
that opens a detail page with a private preview, Download, Approve, and Reject
controls. The final card supports both drag-and-drop document selection and
the standard file picker. Volunteer documents can also be optionally uploaded
while creating the account using one drag-and-drop or browse field for each
required document type. The upload fields appear when Barangay Responder is
selected; new documents start pending review.
Clearing the search resets the search and all list filters. Search
submits on Enter. Role,
document-type, and verification selectors use the shared dropdown component;
document types already uploaded for a volunteer remain disabled. Role, account
status, and verification filters apply immediately when a dropdown selection
changes.

## Routes and permissions

Authentication uses Laravel session login/logout. `GET /` redirects to `/login`.
`GET /dashboard` (`DashboardRedirectController`) sends each user to their role
dashboard. The `role` middleware alias (`EnsureUserHasRole`) protects every
role-specific group; mutating FormRequests also authorize Admin actions where
those requests are used.

| Route name | Method and URL | Purpose |
| --- | --- | --- |
| `login` / `login.store` | `GET`/`POST /login` | Sign in |
| `logout` | `POST /logout` | Sign out |
| `dashboard` | `GET /dashboard` | Redirect to the role dashboard |
| `admin.dashboard` | `GET /admin/dashboard` | Admin landing page |
| `admin.users.index/create/store/edit/update` | `/admin/users…` | List, create, edit users; volunteer creation accepts optional documents in the same form |
| `admin.users.password` | `PATCH /admin/users/{user}/password` | Reset password |
| `admin.users.activation` | `PATCH /admin/users/{user}/activation` | Toggle active/inactive |
| `admin.users.verification` | `PATCH /admin/users/{user}/verification` | Verify or revert a volunteer |
| `admin.users.documents.store` | `POST /admin/users/{user}/documents` | Upload a volunteer document |
| `admin.users.documents.show` | `GET /admin/users/{user}/documents/{document}` | Download an owned private document |
| `admin.users.documents.review.show` | `GET /admin/users/{user}/documents/{document}/review` | View document details and review controls |
| `admin.users.documents.preview` | `GET /admin/users/{user}/documents/{document}/preview` | Privately preview an owned PDF or image document |
| `admin.users.documents.review` | `PATCH /admin/users/{user}/documents/{document}/review` | Approve or reject a document |
| `users.avatar` | `GET /users/{user}/avatar` | Serve a private profile picture to authenticated users |
| `admin.account.edit` / `dispatcher.account.edit` / `volunteer.account.edit` | `GET /{role}/account` | Read-only profile view; `?edit=1` opens the signed-in user's edit form |
| `admin.account.update` / `dispatcher.account.update` / `volunteer.account.update` | `PUT /{role}/account` | Update only the signed-in user's profile |
| `admin.account.password` / `dispatcher.account.password` / `volunteer.account.password` | `PUT /{role}/account/password` | Change the signed-in user's password |

Admin user and document routes sit in the `auth` + `role:admin` group. Volunteer
routes sit in the `auth` + `role:volunteer` group.

## My Account profile view

The role-specific My Account route opens in read-only mode and displays the
signed-in user's profile picture, name fields, username, email, contact number,
role, account availability, and volunteer barangay/verification details when
present. `Edit Profile` adds `?edit=1` and shows the existing prefilled account
form. Cancel returns to read-only mode; successful updates redirect there as
well. Validation redirects preserve edit mode and old form values. Password
change remains available separately on the account page. Admin user-management
routes and screens are unaffected.

## Validation rules

- **User:** first and last names required (up to 75 characters); middle name
  optional (up to 75 characters); suffix optional (up to 20 characters);
  username required, unique, `alpha_dash`; email required and unique; `role_id`
  must be an existing `admin`/`dispatcher`/`volunteer` role; `barangay` required
  when the role is volunteer; password required, minimum 8 characters, and
  confirmed (on create).
- **Profile picture:** optional JPG, JPEG, PNG, or WebP image up to 20 MB. The
  browser preview checks the same file extensions and size before submission;
  server-side image and MIME validation remains authoritative. Files are stored
  under `profile-pictures` on Laravel's private `local` disk, and the user row
  stores the generated path. The authenticated `users.avatar` route streams the
  image for active, authorized users; it is not placed on the public disk.
  Admins can replace or remove the picture on the user edit form, and signed-in
  users can upload, preview, replace, or remove their own picture in My Account
  using the shared `x-profile-picture-field` component and `UpdateAccountRequest`.
  Apply the new
  `2026_12_04_000000_add_profile_details_and_picture_to_users_table` migration
  with the normal `php artisan migrate` deployment step.
- **Document:** `document_type` must be one of the three types and unique per
  volunteer (field error on `document_type`); `document` must be a PDF/JPG/PNG up
  to 5 MB (field error on `document`).
- **Documents on create:** optional `documents` entries are accepted only for
  volunteer accounts, keyed by required document type, and must be PDF/JPG/PNG
  files up to 5 MB. New records start with `pending` review status.
- **Review and verification:** Review status must be `approved` or `rejected`;
  all three required document types must be approved before profile verification.
  Rejecting a document or uploading a new pending document resets profile
  verification to pending.
- **Self-protection:** Admins cannot deactivate their own account or remove their
  own admin role.

## Authorization and inactive/unverified volunteers

`EnsureUserHasRole` rejects inactive users and inactive or unverified volunteers
with `403` on every `volunteer.*` URL. `StoreIncidentRequest::authorize()` rejects
the same users on the web form and on `POST /api/incidents`. This prevents direct
URL access, not just hidden navigation links.

## Account availability

Account availability is stored as the boolean `is_active` and rendered as
`active` or `inactive`. It is kept separate from incident workflow `status` in
models, requests, and queries.

## Requirement mapping

- `TASK1-001` (volunteer create/update/activate/deactivate):
  `Admin\UserController` (`store`, `update`, `toggleActivation`) with
  `StoreUserRequest`/`UpdateUserRequest` and `admin/users` views.
- `TASK1-002` (dispatcher/admin account management): same controller and requests,
  allowed roles enforced by `Rule::exists('roles', …)`, passwords hashed via the
  `User` model `hashed` cast.
- `TASK1-003` (authentication, sessions, redirects): `Auth\LoginController`,
  `DashboardRedirectController`, `auth`/`guest` middleware, and the `role`
  middleware alias in `bootstrap/app.php`.
- `TASK1-004` (role authorization, reject inactive volunteers):
  `EnsureUserHasRole` and `StoreIncidentRequest::authorize()`.
- `TASK1-005` (volunteer document persistence and review): `VolunteerDocument`
  model, private storage, `Admin\VolunteerDocumentController`, protected
  download, per-document review, and verification gating in
  `Admin\UserController::toggleVerification`.
- `TASK1-006` (active/inactive availability): `users.is_active`, the toggle
  action, and the `Active`/`Inactive` display in the users table.
- `TASK1-007` (validation and safe errors): the admin form requests return
  field-level errors; passwords are never displayed or logged.
- `TASK1-008` (structured names and profile pictures): the shared user form
  partial, `x-profile-picture-field`, `HasUserProfileRules` (including optional
  `contact_number`), `ProfilePictureStorage`, the users migration, and the
  authenticated avatar route handle validation, private persistence, drag-and-drop
  preview, replacement, removal, and display in shared avatars and account profiles.
- `TASK1-009` (read-only My Profile and explicit editing): `AccountController`
  loads profile details for the account view; `account.edit` renders the
  two-column read-only profile and Change Password layout or the prefilled edit
  form (`?edit=1`), and successful `account.update` redirects to the read-only
  state (including self-service profile picture upload, replacement, and removal
  via `UpdateAccountRequest` and `ProfilePictureStorage`). The Admin `create`
  user view shares the same two-column layout, icon-prefixed fields, `PH +63`
  contact prefix, status toggle, and `x-profile-picture-field` component via the
  shared `admin.users.partials.form` partial. The Admin `edit` user view keeps
  its existing View/Review toggle layout (`data-user-edit-toggle`,
  `admin-user-edit.js`) instead, so the existing coverage in
  `AdminUserAccessTest` (View/Review text, disabled fields until Edit is
  pressed) keeps passing; it does not yet use the shared partial or expose
  profile-picture editing.

## Verification status

Focused coverage for user access, private document handling, document review,
and verification gating lives in
`backend/tests/Feature/AdminUserAccessTest.php`; authentication coverage lives
in `backend/tests/Feature/WebAuthenticationTest.php`.
