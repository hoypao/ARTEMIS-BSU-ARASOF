# ARTEMIS — Laravel Edition

**Artistic Resource and Talent Enterprise Management using Intelligent Systems**
Office of Culture and Arts, BatStateU ARASOF-Nasugbu

ARTEMIS digitizes the OCA's application, evaluation, and monitoring workflows for
student-artists under RPAG (Recognized Performing Arts Group) — from admission
appeal through audition, stipend, PATHFit exemption, BANTOG recognition, event
attendance, and faculty-compliance escalation. The active account types are
Student, OCA Admin, and Trainer/Coach.

It began as a **Laravel 13** port of an earlier plain-PHP prototype (routing,
controllers, middleware, and Blade views now follow the Laravel MVC structure),
and has since grown original features on top of that port — QR-based event
check-in, trainer audition rating, and the public admission-appeal channel —
that did not exist in the original prototype. Every non-obvious business rule in
the code is commented with its source citation (`Art. <Roman numeral> Sec. <n>`
for the Culture and Arts Development Manual, `WI-OCA-<nn>` for the corresponding
Work Instruction), cross-checked against the official BatStateU-QEO-OCA-03
documents.

## Features

**Public (no login required)**
- Landing page and public Events listing
- Application status tracker (by reference code, no account needed)
- Ask Spartan — a rule-based assistant that answers questions about OCA policy
- Admission Appeal — a documentary-evidence appeal form for prospective
  student-artists who did not initially qualify for admission (WI-OCA-02)

**Student**
- Submit Audition / Recruitment, Stipend, BANTOG Recognition, and External
  Invitation applications with their required documents. Contact OCA for new
  PATHFit exemption requests. Prospective applicants use the public appeal form.
- Track submitted applications through every review stage
- RSVP to events (off-campus events require an extra travel-acknowledgment step)
- Event Check-In QR code — a personal QR shown on the dashboard that OCA staff
  scan at the venue to mark attendance automatically
- Submit a Report of Grades for OCA verification and file benefit-completion reports
- Profile photo upload

**OCA Admin**
- Multi-stage application review and access to historical application records
- Events management (create/edit), attendance tracking, and a camera-based QR
  scanner to check students in at the venue
- Announcements, faculty non-compliance complaint intake, trainer evaluations
  (Trainer Level Equivalency), activity honoraria, BANTOG evaluator records,
  partner organization / MOA tracking, admission appeal review, academic
  support / student mentorship tracking, QEO KPI reporting, and system settings

**Trainer / Coach**
- Review applications submitted by assigned RPAG members and provide the
  required endorsement, score, and Pass/Fail recommendation

## Current OCA workflow and local checks

OCA owns the active application process and final system decisions. Assigned
trainers record audition evaluations before OCA decides; PATHFit faculty and
College Deans retain their existing academic and compliance responsibilities.
The former PATHFit Faculty, College Dean, and TAO Central accounts and portal
routes have been retired. Existing application, benefit, appeal, and compliance
records are retained. The source Manual remains reference material.

Use PHP 8.3 for Artisan. Restore frontend dependencies with `npm ci`, then run
`npm run build`. The committed dependency lock makes this repeatable.

`php artisan artemis:health` provides a read-only database/build check and lists
legacy application/appeal evidence gaps without inventing decision references
or history. It replaces `db:show --counts` for this local MariaDB setup.
Use `--json` for machine-readable results.

Text PDFs and DOCX résumés are extracted locally. Scanned images require a
configured Tesseract executable or manual review. Talent suggestions remain
advisory, and dance video checks verify duration before trainer evaluation.
OCA BANTOG scores preserve previous/new values in history and are locked after
the final decision.

## Tech Stack

- **Backend**: Laravel 13 on PHP 8.3, routed/authorized through
  Laravel's router and custom role middleware, but with **all business logic
  in raw PDO** (`app/Support/*.php` function libraries) — no Eloquent models
  or query builder anywhere in the app
- **Database**: MySQL (XAMPP), schema tracked via Laravel migrations
- **Frontend**: server-rendered Blade views, Tailwind CSS, Chart.js, Lucide icons
- **Email**: PHPMailer over Gmail SMTP
- **Security**: Google reCAPTCHA on public forms, rate-limited login attempts,
  CSRF protection
- **QR check-in**: `qrcode-generator` (client-side QR generation) +
  `jsQR` (camera-based decoding) — no external QR service or APIq

## Requirements

- **PHP 8.3** — installed at `C:\xampp\php83` (separate from XAMPP's PHP 8.0,
  which the legacy system keeps using)
- **XAMPP MySQL** running
- Composer (already used to install dependencies)

## First-time setup (fresh database)

```powershell
cd C:\xampp\htdocs\artemis-laravel
C:\xampp\php83\php.exe artisan migrate
```

This recreates the full schema (25 tables) from
`database/migrations/2026_07_25_000000_create_artemis_schema.php`. If you're
instead pointing at the existing dev copy of `artemis_db` (same accounts, same
data as below), skip this — the schema is already there.

## Running the app

The easiest option on Windows is to double-click **`serve.bat`** in the project
folder. The launcher starts XAMPP MySQL when the local database needs it,
checks that ARTEMIS can reach its configured database, and starts the audition
and grade review workers. It opens **http://localhost:8000** after the login
page responds. Keep its terminal window open while using ARTEMIS and press
`Ctrl+C` to stop the web server.

To start it from PowerShell instead:

```powershell
cd C:\xampp\htdocs\artemis-laravel
.\serve.bat
```

The equivalent manual command is:

```powershell
cd C:\xampp\htdocs\artemis-laravel
powershell -ExecutionPolicy Bypass -File .\scripts\serve-artemis.ps1
```

Then open **http://localhost:8000**

Use `.\serve.bat --check` to check project dependencies and database access
without starting services. Use `.\serve.bat --no-browser` to start or reuse the
local server without opening a browser tab.

The Windows launchers load `config/php/artemis-uploads.ini` for this project:
100 MB per uploaded file and 160 MB per multipart request. The application
still enforces its smaller 10 MB document and 5 MB profile-photo limits.
This avoids PHP's default 2 MB upload cap rejecting valid files before Laravel
receives them. Restart an already running ARTEMIS server after changing these
settings; the global PHP configuration and other projects are unaffected.
For production hosting, configure equivalent PHP and web-server request limits.

Grade uploads queue an advisory AI review. The Windows launcher starts the grade worker.
For other launch methods, run `php artisan queue:work academic-grade` alongside
the web server. The worker uses the existing `DOCUMENT_SCREENING_OLLAMA_*`
settings with a loopback URL such as `http://127.0.0.1:11434`. OCA records the
official finding after checking the portal or Registrar record.

> `php artisan serve` is single-threaded on Windows (no `pcntl` extension, so it
> can't fork worker processes) — fine for solo development, but requests queue
> up one at a time under concurrent load. For a live multi-user demo, serve
> through XAMPP's Apache (already configured for this project's `.htaccess`)
> instead.

> Use `localhost`, not `127.0.0.1` — the Google reCAPTCHA site key is registered
> for the `localhost` domain only. (Everything else works on either host.)

Demo accounts (same database as the legacy system):

| Role            | Email                             | Password    |
|-----------------|------------------------------------|-------------|
| Admin           | admin@batstate-u.edu.ph            | admin123    |
| Student         | 23-75900@g.batstate-u.edu.ph        | student123  |
| Student         | maria.santos@g.batstate-u.edu.ph    | student123  |
| Student         | carlo.reyes@g.batstate-u.edu.ph     | student123  |
| Student         | ana.lim@g.batstate-u.edu.ph         | student123  |
| Trainer         | trainer@batstate-u.edu.ph          | trainer123  |
| Trainer         | liza.fernandez@batstate-u.edu.ph    | trainer123  |
| Trainer         | jerico.mendoza@batstate-u.edu.ph    | trainer123  |

The login page shows demo quick-fill buttons only in local/testing environments.
The Student button uses `23-75900@g.batstate-u.edu.ph`.

## How the legacy code maps to Laravel

| Legacy (plain PHP)                  | Laravel                                          |
|-------------------------------------|--------------------------------------------------|
| `index.php`, `login.php`, … (pages) | `app/Http/Controllers/*` + `resources/views/pages/*.blade.php` |
| `actions/**/*.php` (form/AJAX handlers) | Controller methods behind named POST routes  |
| `includes/*.php` (business logic)   | `app/Support/*.php` (autoloaded function libraries) |
| `includes/auth.php` require_role()  | `role:student` / `role:admin` route middleware (`app/Http/Middleware/EnsureRole.php`) |
| Custom CSRF token (`csrf_token` field) | Laravel CSRF, extended to accept the legacy field name (`app/Http/Middleware/VerifyCsrfToken.php`) |
| `config/database.php` getDB()       | Laravel DB connection (`getDB()` shim returns its PDO) |
| `assets/`, `manifest.json`, uploads | `public/assets/`, `public/manifest.json`, `public/uploads/documents/` |
| `.env` (custom parser)              | Laravel `.env` (same variable names for MAIL_* / RECAPTCHA_*) |

Route map (old URL → new URL):

- `index.php` → `/` · `login.php` → `/login` · `events.php` → `/events`
- `track_application.php` → `/track` · `ask_spartan.php` → `/ask-spartan`
- `reset_password.php` → `/reset-password`
- `student_dashboard.php` → `/student/dashboard`
- `admin_dashboard.php` → `/admin/dashboard`
- `actions/...` → matching POST routes (see `routes/web.php`)

Routes with no legacy equivalent (added after the port, not part of the
original prototype):

- `/appeal/apply` — public Admission Appeal form (`AdmissionAppealController`)
- `/trainer/dashboard` — Trainer/Coach dashboard
- `/admin/events/checkin` — QR check-in scan endpoint
- `/trainer/audition/rate` — Audition Rating submission

Intelligent-systems modules ported verbatim into `app/Support/`: eligibility
engine, PATHFit equivalency matrix, RPAG talent matcher, trainer level
equivalency engine, faculty non-compliance escalation, QEO KPI tracker, and the
Ask Spartan assistant.

## Notes

- **Schema is tracked via Laravel migrations**
  (`database/migrations/2026_07_25_000000_create_artemis_schema.php`) — before
  this, schema changes were applied by hand with raw SQL directly against the
  live database, which made the DB structure hard to reproduce on another
  machine. Run `php artisan migrate` on a fresh database to recreate it; the
  live dev copy of `artemis_db` already has the migration marked as applied,
  so re-running `migrate` against it is a no-op and won't touch existing data.
- **Sessions** are Laravel file sessions (`SESSION_DRIVER=file`) — no session
  table is needed in the database.
- **MySQL strict mode is off** (`config/database.php` → `'strict' => false`)
  for parity with the legacy PDO connection: the dashboard's `GROUP BY`
  aggregate queries rely on the server-default sql_mode.
- **Email** still goes through PHPMailer + Gmail SMTP, exactly like the legacy
  `includes/mailer.php` (same `.env` variables).
- **QR event check-in requires a secure context.** `getUserMedia()` (the
  camera API the admin scanner uses) only works over HTTPS, or over plain HTTP
  on `localhost`/`127.0.0.1` for local dev. On any other hostname over plain
  HTTP, the scanner shows a clear inline error instead of failing silently —
  serve over real HTTPS before demoing this off `localhost`.
- The legacy system remains untouched at `C:\xampp\htdocs\ARTEMIS (1)`
  (and its Apache-served clone at `http://localhost/ARTEMIS`).

## Tests

```powershell
cd C:\xampp\htdocs\artemis-laravel
C:\xampp\php83\php.exe artisan test
node tests\smoke.cjs
```

The PHPUnit suite uses the separate local MySQL database `artemis_test`, as
configured in `phpunit.xml`. This prevents workflow tests from writing to the
development records in `artemis_db`. Create the test database from a local
development snapshot before its first run, then apply future schema changes to
both databases. Never configure PHPUnit to use a production database.

Read-only smoke suite (ported from the legacy `tests/smoke.js`): lints all PHP,
loads every public page checking for console/page errors, verifies guest
guards, exercises the Ask Spartan endpoint, logs in with the demo accounts, and
cross-checks the six application types' document-requirement forms against
`app/Support/document_requirements.php`. Logged-in checks are skipped
automatically when reCAPTCHA keys are configured (scripted logins can't solve
the widget) — blank the two `RECAPTCHA_*` keys in `.env` and restart the server
to run the full suite. Latest full run: **26 passed, 0 failed** (re-verified
2026-07-25).

The Laravel feature suite covers access to the three active portals, rejection of
stale sessions for retired roles, and permission checks on historical evidence.
PATHFit evidence and recorded grades remain covered by the workflow tests.
