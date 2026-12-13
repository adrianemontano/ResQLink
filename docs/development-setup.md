# Development setup and update runbook

This guide lists what to run after a fresh clone and after pulling or merging
changes from a remote branch. Run application commands from `backend/`.

## Prerequisites

For future mobile work, also install a Node version supported by the selected
Expo SDK, Android Studio and its compatible Android SDK/JDK tooling, and Android
platform tools. Exact versions must be selected and recorded during the
Expo/React Native/MapLibre compatibility proof of concept. The Expo SDK 58
foundation is generated under `mobile/`; its physical-device MapLibre proof is
still pending.

The Laravel Sanctum mobile API is implemented. Contributors updating an
existing database must also follow
[`mobile/sanctum-migration-guide.md`](mobile/sanctum-migration-guide.md).

## Planned Expo Android workflow

MapLibre React Native cannot run in Expo Go. After the fresh `mobile/` project
is created and its native dependencies and config plugin are installed, create
a local development build with `npx expo run:android` or use an EAS development
build. Start Metro for the installed client with
`npx expo start --dev-client`. Rebuild after native dependency, config-plugin,
Expo/React Native runtime, or native configuration changes.

A physical phone must use the laptop LAN IP, for example
`http://<LAPTOP_LAN_IP>:8000/api` and
`http://<LAPTOP_LAN_IP>:8080/styles/<STYLE_ID>/style.json`; phone `localhost`
does not reach the laptop. Keep devices on the same network, bind services to
reachable interfaces, allow firewall ports, and use only debug-scoped cleartext
HTTP allowances. Production endpoints require HTTPS. An Expo tunnel does not
automatically expose Laravel or TileServer.

- PHP 8.3 or newer with the extensions listed in the root `README.md`
- PHP `zip` extension for Dispatcher XLSX report downloads
- PHP upload limits `upload_max_filesize = 25M` and `post_max_size = 130M`, so
  incident videos can be uploaded (see the root `README.md`)
- Composer 2
- Node.js 20 or newer and npm
- MySQL 8.0 or MariaDB 10.6 or newer

The volunteer incident form and dispatcher incident map share MapLibre and a
local TileServer GL process. Their packages are declared in
`backend/package.json`.

The incident form accepts up to five additional media files, each up to 25 MB.
Before starting Laravel, configure the loaded `php.ini` with
`upload_max_filesize=25M` and `post_max_size=150M`. Run `php --ini` from
`backend/` to find the loaded file. The request limit must cover all selected
attachments and multipart form data; otherwise PHP rejects the request before
Laravel can validate it. Restart the Laravel server after changing these
settings.

## Map view quick start

Run the dependency installation once from the repository root:

```powershell
cd backend
npm.cmd install --ignore-scripts=false
```

Then keep three PowerShell terminals open. In each terminal, change to the
`backend/` directory and run one of these commands:

```powershell
# Terminal 1: Laravel application server
php artisan serve

# Terminal 2: Vite frontend asset server
npm.cmd run dev

# Terminal 3: local map tile server
npx.cmd tileserver-gl-light public/maps/osm-2020-02-10-v3.11_philippines_cebu.mbtiles --port 8080
```

All three processes must remain running for the map page and its local map
background to render during development. Open the application at
`http://127.0.0.1:8000`, then visit the volunteer incident form or dispatcher
map. If this is a fresh clone, complete the full setup below before starting
the servers.

## After a fresh clone

From the repository root:

```powershell
cd backend
composer install
npm.cmd install --ignore-scripts=false
Copy-Item .env.example .env
php artisan key:generate
```

Create a MySQL database named `resqlink`, then set the correct local credentials
in `backend/.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=resqlink
DB_USERNAME=root
DB_PASSWORD=your_mysql_password
```

After fetching changes that affect incident reporting or dashboards, run the
pending migrations against the same MySQL database configured in `.env`:

```bash
php artisan migrate
```

This is required when the database was imported through phpMyAdmin and does
not yet contain the incident compatibility columns used by the application.

Clear cached configuration and initialize the database:

```powershell
php artisan config:clear
php artisan migrate:fresh --seed
```

`migrate:fresh` deletes every table in the configured database. Use it for a
new or disposable development database only.

## After pulling or merging remote changes

From `backend/`, update both dependency sets and apply pending migrations:

```powershell
composer install
npm.cmd install --ignore-scripts=false
php artisan config:clear
php artisan migrate
```

These dependency commands are safe to run when the lock files did not change.
Do not copy `.env.example` over an existing `.env`; that would replace local
database credentials and the application key. Review new environment variables
manually by comparing `.env.example` with the branch or commit you pulled.

Use `php artisan migrate:fresh --seed` after a pull only when the local database
is disposable and a complete reset is intentional. Otherwise use
`php artisan migrate`.

## Start the application

Keep three PowerShell terminals open in `backend/`.

Terminal 1 — Laravel:

```powershell
php artisan serve
```

Terminal 2 — Vite:

```powershell
npm.cmd run dev
```

Terminal 3 — local map server:

```powershell
npx.cmd tileserver-gl-light public/maps/osm-2020-02-10-v3.11_philippines_cebu.mbtiles --port 8080
```

Verify the services:

- Laravel: `http://127.0.0.1:8000`
- Tile server: `http://localhost:8080`
- Volunteer incident map: `http://127.0.0.1:8000/volunteer/incidents/create`
- Dispatcher incident map: `http://127.0.0.1:8000/dispatcher/map`

Both maps use the shared TileServer Positron style at
`http://localhost:8080/styles/positron/style.json`. Set the following value in
each developer's `backend/.env`:

```env
LOCAL_MAP_STYLE_URL=http://localhost:8080/styles/positron/style.json
APP_TIMEZONE=Asia/Manila
```

A default `tileserver-gl-light` install only serves the `basic-preview` style;
`http://localhost:8080/styles/positron/style.json` returns 404 unless Positron
has been added to the local TileServer. If the map background is blank, check
`http://localhost:8080` for the available styles and, until Positron is
provided, use:

```env
LOCAL_MAP_STYLE_URL=http://localhost:8080/styles/basic-preview/style.json
```

After changing `.env`, refresh the app. If Laravel has cached configuration,
clear it from the `backend/` directory with `php artisan config:clear`.

## Upload limits in local development

`public/.user.ini` and `public/.htaccess` raise PHP's upload limits for incident
photos and videos (25 MB per file, 130 MB per request), but only Apache and
PHP-FPM read them. `php artisan serve` starts a child `php -S` process that does
**not** inherit `-d` options either, so it keeps PHP's defaults (2 MB per file,
8 MB per request) and video uploads fail with "could not be uploaded" or HTTP 413.
To test uploads locally, run PHP's built-in server directly from `backend/public`:

```bash
cd backend/public
php -d upload_max_filesize=25M -d post_max_size=130M -S 127.0.0.1:8000 \
    ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

## Development accounts

After successful seeding, use these accounts:

| Role | Email | Password |
| --- | --- | --- |
| Administrator | `admin@resqlink.local` | `Admin@12345` |
| Dispatcher | `a@gmail.com` | `admin123` |
| Default Volunteer | `volunteer@resqlink.local` | `Volunteer@12345` |
| Mock Defense Responders (10 verified) | `responder.<barangay>@resqlink.local` (e.g. `responder.mabolo@resqlink.local`) | `Volunteer@12345` |

The values can be overridden by the corresponding `DEFAULT_*` variables in
`.env`.

## Volunteer Expo app

The Android-first Expo foundation lives in `mobile/`. From that directory,
install its locked dependencies and configure the public development URLs:

```powershell
npm.cmd install
Copy-Item .env.example .env.local
```

Set `EXPO_PUBLIC_API_BASE_URL` to the Laravel `/api` address and
`EXPO_PUBLIC_MAP_STYLE_URL` to the local TileServer style. A physical phone
must use the laptop's reachable LAN address; `localhost` refers to the phone.
Never put credentials, bearer tokens, database details, or Laravel secrets in
Expo public environment variables.

### Run the UI with Expo Go

Expo Go can run the current welcome, sign-in, volunteer home, and incident
report screens. It cannot load the native MapLibre map; use the development
build workflow below when validating map features.

From the repository root, start Laravel first so a phone can reach the API:

```powershell
cd backend
php artisan serve --host=0.0.0.0 --port=8000
```

In a second terminal, find the laptop's LAN IPv4 address with
`ipconfig`, then configure `mobile/.env.local`:

```env
EXPO_PUBLIC_API_BASE_URL=http://<LAPTOP_LAN_IP>:8000/api
EXPO_PUBLIC_MAP_STYLE_URL=http://<LAPTOP_LAN_IP>:8080/styles/basic-preview/style.json
```

Keep the phone and laptop on the same Wi-Fi network. Then start Expo from the
`mobile/` directory:

```powershell
cd mobile
npm.cmd install
npx.cmd expo start
```

Scan the QR code with Expo Go on Android, or press `a` to open an available
Android emulator. If the device cannot connect, verify the LAN IP, firewall
port 8000, and that Laravel was started with `--host=0.0.0.0`. Use `npx.cmd
expo start --tunnel` only for Metro connectivity; it does not expose Laravel
or the local TileServer automatically.

### Run with the Expo development build

MapLibre requires an Expo Development Build, so use this workflow for map
features and native configuration:

```powershell
cd mobile
npx.cmd expo run:android --device
npx.cmd expo start --dev-client
```

Rebuild after native dependency, config-plugin, Expo/React Native runtime, or
native configuration changes. Laravel's Sanctum endpoints are documented in
the [migration guide](mobile/sanctum-migration-guide.md). Use HTTPS outside
local development.

## Pending database migrations

`2026_12_04_000001_add_review_columns_to_volunteer_documents_table` (TASK1,
Jassy) repairs older local databases whose `volunteer_documents` table was
created with `uploaded_at` / `verified_at` and no review columns. Symptom:
Admin → edit a Barangay Responder fails with `Unknown column 'review_status'`.
It adds `mime_type`, `review_status`, `reviewed_by`, and `reviewed_at` only when
missing and marks documents with `verified_at` as `approved`; fresh databases
are unaffected. Run `php artisan migrate`.

This merge adds Sanctum's personal access-token table, removes the retired
custom mobile-token table, and adds response-team and dispatch-tracking schema.
Review the migration files and configured database before applying them. From
`backend/`, use `php artisan migrate` on an existing database; do not use
`migrate:fresh` unless that database is disposable. Existing
`incident_histories` continues to provide status, actor, and timestamp history.

### Mock defense dataset & verification

To seed the full mock defense dataset (at least 8 responders, 20+ incidents per category across all statuses and severities, with complete status transition histories):

```powershell
php artisan db:seed --class=MockDefenseSeeder
```

To run verification queries confirming counts and sample records:

```powershell
php artisan mock-defense:verify
```


## Map-server troubleshooting on Windows

### Missing `node_sqlite3.node`

If TileServer cannot locate the SQLite bindings, npm lifecycle scripts were
probably disabled. Check the setting:

```powershell
npm.cmd config get ignore-scripts
```

If it prints `true`, rebuild SQLite with its install script enabled:

```powershell
npm.cmd rebuild sqlite3 --ignore-scripts=false
node -e "require('sqlite3'); console.log('SQLite binding loaded successfully')"
```

### Missing `tileserver-gl-styles/styles`

TileServer GL Light 5.6.0 may look for preview styles inside its own nested
`node_modules` directory even when npm hoists the package to the project root.
Install the style dependency at the expected location:

```powershell
npm.cmd install --prefix .\node_modules\tileserver-gl-light tileserver-gl-styles@2.0.0 --no-save --ignore-scripts=false
```

Confirm the directory exists, then restart the map server:

```powershell
Test-Path .\node_modules\tileserver-gl-light\node_modules\tileserver-gl-styles\styles
npx.cmd tileserver-gl-light public/maps/osm-2020-02-10-v3.11_philippines_cebu.mbtiles --port 8080
```

The `Test-Path` command should return `True`.

On Linux or macOS, when `node_modules/tileserver-gl-styles` already exists at the
project root, a symlink avoids a second download (run from `backend/`):

```bash
ln -s ../../tileserver-gl-styles node_modules/tileserver-gl-light/node_modules/tileserver-gl-styles
```

If the server instead fails with `Could not locate the bindings file`, rebuild
SQLite first: `npm rebuild sqlite3 --ignore-scripts=false`.

## Common cautions

- Do not commit `.env` or disclose its generated `APP_KEY` and passwords.
- Do not run `npm audit fix --force` without reviewing the proposed breaking
  dependency upgrades.
- Use `npm.cmd` on Windows when PowerShell blocks `npm.ps1`.
- Restart Laravel after changing `.env` or clearing configuration.
