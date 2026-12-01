# Dispatcher and volunteer enhancements — implementation notes

This change set extends the existing ResQLink Notify–Receive–Dispatch workflows without granting Dispatchers admin user-management permissions. The static visual review is [dispatcher-enhancements.html](../design-system/mockups/dispatcher-enhancements.html).

## Decisions and scope

- **Notifications:** database notifications with authenticated 11-second polling. It uses existing Laravel sessions and avoids introducing WebSocket infrastructure for the current prototype. High/Critical items receive stronger red treatment and a distinct sound pattern; sound is optional/mutable.
- **Status history:** reuse `incident_histories` (`status_id`, `changed_by`, `changed_at`, `notes`) as the source for stage and resolution timing. No duplicate `incident_status_logs` table is added.
- **My Account:** Admins, Dispatchers, and Volunteers can edit their own profile and password. Password changes require the new password and confirmation, but not the current password; reusing the existing password is rejected. Account creation, activation, and password resets for other people remain Admin-only.
- **Mobile tokens:** the API now issues Laravel Sanctum personal access tokens with a 30-day expiry and abilities. The retired custom `mobile_access_tokens` table is dropped by migration; volunteers must log in again. The Expo client foundation is present, while its login and incident UI integration remains pending.
- **Reports:** the Dispatcher Reports module is removed. Admin reports and their PDF/XLSX exports remain available.
- **Time:** timestamps are displayed and grouped in `Asia/Manila`; configure `APP_TIMEZONE=Asia/Manila`.
- **Photo:** accepted types are JPEG/PNG up to 5 MB after client-side resize/compression and server validation. Files are stored on Laravel's private `local` disk and streamed only through authenticated Dispatcher/Admin routes.

## Database migration proposal / implementation

The mobile authentication migration creates Sanctum's `personal_access_tokens` table and removes the retired `mobile_access_tokens` table. The response-team migrations add response teams, incident/team assignments, and dispatch tracking. Existing incident histories continue to provide the status/actor/time audit trail; do not duplicate these fields or tables.

Apply the pending migrations only after reviewing the target database. `migrate:fresh` is destructive and must only be used on a disposable database.

## Manual acceptance checklist

1. **Received status action:** On a Reported incident, the Received action is light orange with Rosewood text. Check hover, pressed, keyboard focus, disabled, and contrast states; verify other statuses remain distinct.
2. **Reporter and timestamps:** Confirm queue, dashboard queue, and detail show the volunteer's full name, available barangay/contact, and `M d, Y, h:i A` Asia/Manila report time. Confirm each history row shows status, actor, and local timestamp.
3. **Notifications:** Submit a volunteer incident in one session while an authenticated Dispatcher page stays open. Within 11 seconds confirm unread badge, dropdown data, toast, sound/mute, and Critical/High emphasis. Open an incident, mark one notification read, then mark all read. Verify a non-dispatcher cannot call notification endpoints.
4. **Forced password:** Create an Admin-managed account and log in using its temporary password. Confirm all other web routes redirect to Change Password. Check too-short password, same password, mismatched confirmation, show/hide, strength meter, success, and return to role dashboard. Repeat mobile login; confirm the API rejects incident submission until password change, and the bearer is stored securely. Reset an account as Admin and repeat.
5. **My Account:** Confirm Admins, Dispatchers, and Volunteers can edit only their own name, username, email, contact number, and password. Verify a password change needs only a new password and confirmation, rejects reusing the current password, and that attempts to access Admin user management remain forbidden.
6. **Photos:** Submit with no photo and with camera/gallery JPEG/PNG near the 5 MB limit. Verify preview/remove before upload, compressed size, private file storage, detail thumbnail/lightbox/download, explicit no-photo state, and that unauthorized users cannot fetch the file.
7. **UI Consistency and Required Fields:** Check that incident action buttons ('Mark as completed', '+ Add update') use standard control height (40px) rather than oversized padding. In the 'Add update' modal, confirm Category uses a clean `<select>` dropdown rather than button chips, and that modal buttons ('Cancel' and 'Update') share consistent height, typography, and border radius. Verify required form fields across the application display a red asterisk indicator (`*`).

## Setup notes

8. **Status Dropdown & Dedicated Dispatch Screens:** Verify the 'Update status' dropdown matches the mockup with four actions: Reported, Cancel Dispatch, Dispatched (Re-dispatch team), and Completed. Verify that 'Dispatched (Re-dispatch team)' and 'Cancel Dispatch' navigate to dedicated full-page screens with search filters, multi-select checkboxes for teams, and note inputs.
9. **Volunteer Camera Capture:** Verify that on the Volunteer incident create page, the 'Take a photo' button triggers direct camera capture alongside file selection.

After pulling these changes, install Laravel dependencies with `composer install`, review and apply pending migrations, then clear config cache. From `mobile/`, run `npm.cmd install`, copy `.env.example` to `.env.local`, and set the public API and map-style URLs to reachable development services. MapLibre requires an Expo Development Build; Expo Go is not sufficient. Use HTTPS outside local development. Verify `ZipArchive` is enabled before XLSX export.

The `APP_TIMEZONE` setting changes application timestamps to Manila time. Existing timestamp values remain as stored; verify legacy records before rollout and migrate/backfill them only if their original timezone is known.
