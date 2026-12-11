# TASK1 — Jassy: Remaining User Access Work

## Development accounts

`DatabaseSeeder` creates the `admin`, `dispatcher`, and `volunteer` roles and
development accounts. The default Admin is `admin` / `admin@resqlink.local` /
`Admin@12345`; Dispatcher is `Angela` / `a@gmail.com` / `admin123`; Volunteer is
`volunteer` / `volunteer@resqlink.local` / `Volunteer@12345`. These credentials
are development-only and may be overridden by the documented environment values.

## Implemented by code inspection

- Session login/logout and role-protected Admin, Dispatcher, and Volunteer routes.
- Admin user listing, creation, editing, password reset, activation, and
  volunteer verification.
- Structured first/middle/last name and suffix fields, with required first and
  last names, plus private profile-picture upload, preview, replacement,
  removal, and display.
- My Account now opens in read-only profile mode; the signed-in user must choose
  Edit Profile to show the prefilled form (including self-service profile picture
  upload, preview, replacement, and removal), with save and cancel returning to
  the read-only view.
- Volunteer profiles and document metadata relationships.
- Upload of the three required document types: endorsement letter, barangay
  clearance, and certificate of residency.
- Private default-disk storage for PDF/JPG/PNG uploads up to 5 MB, with duplicate
  document types rejected for a volunteer.
- Direct volunteer-route and submission authorization for active, verified
  volunteers.
- Admin-managed response teams now come from the `Bugais` branch
  (`ResponseTeam`; see the merge note under "Teams and team leads").

## Teams and team leads

**Merge note — 2026-12-04:** the `Bugais` merge replaced the system described
in this section with the Bugais `ResponseTeam` system (typed leader and member
names, `admin.teams.*` index/show/edit/store/members/toggle routes, and Team
Availability). `Team`, `team_user`, `StoreTeamRequest`, `UpdateTeamRequest`
and the `admin.teams.activation` route were removed. The rest of this section
is kept for history only.

Added from the 2026-11-27 feedback checklist
(`docs/tasks-2/pm-work/feedback-2026-11-27-checklist.md`, item 5).

- Data: `teams` (`name` unique, optional `barangay`, `team_lead_id`,
  `is_active`) and the `team_user` membership pivot.
- Rules enforced by `StoreTeamRequest` / `UpdateTeamRequest`:
  - Members must be Barangay Responder (`volunteer` role) accounts; at least
    one member is required.
  - A Barangay Responder belongs to at most one team (unique `team_user.user_id`).
    The form lists responders already in another team but disables them.
  - The team lead is required and must be one of the selected members.
- Teams are deactivated, not deleted, so later dispatch history (feedback item 4)
  can keep referring to them.
- Admin sidebar: Management → Teams.
- Coverage: `backend/tests/Feature/AdminTeamManagementTest.php` (written, not yet
  executed; the local PHP install lacks `pdo_sqlite`).
- Not included yet: dispatching a team to an incident (TASK3, Angela, item 4),
  which waits on the CCDRRMO process answer (item 7).

## Confirmed remaining gaps

- Add search to the Admin user list as required by `TASK1`.
- Add a protected document view/download route. Files are stored privately, but
  this checkout does not provide an authorized retrieval action.
- Add individual document approve/reject actions and persist the reviewer and
  review timestamp already represented by the data model.
- Review self-deactivation and self-role-change protections against the final
  approved account-management rules.
- Add focused coverage for account edits, password reset, role changes,
  volunteer verification, upload validation, duplicate document types,
  protected downloads, and document review.

## Existing routes

| Route name | Method and URL | Purpose |
| --- | --- | --- |
| `admin.users.index/create/store/edit/update` | `/admin/users...` | List, create, and edit users |
| `admin.users.password` | `PATCH /admin/users/{user}/password` | Reset a password |
| `admin.users.activation` | `PATCH /admin/users/{user}/activation` | Toggle active/inactive |
| `admin.users.verification` | `PATCH /admin/users/{user}/verification` | Verify or revert a volunteer |
| `admin.users.documents.store` | `POST /admin/users/{user}/documents` | Upload a volunteer document |
| `admin.teams.*` | `/admin/teams...` | Response teams (from the Bugais branch; see `docs/implementation/user-access-feature.md`) |
| `users.avatar` | `GET /users/{user}/avatar` | Serve an authorized user's private profile picture |

## Verification status

`backend/tests/Feature/WebAuthenticationTest.php` covers core authentication,
role access, Admin creation of a Dispatcher, and inactive Dispatcher login.
This documentation review did not execute tests or builds. Do not mark TASK1
complete until the remaining gaps are implemented and current automated and
manual results are recorded.

## Definition of done

All TASK1 acceptance criteria are implemented, verified, and documented for
handoff to Tasks 2 and 4.
