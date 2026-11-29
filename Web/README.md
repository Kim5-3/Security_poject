# BoardMap Security — PHP / MySQL application

IT 107 Final Laboratory Project. The stack is PHP 8.2 (XAMPP), MariaDB 10.4, PHPMailer, HTML, CSS, JavaScript and Chart.js.

## Folder layout

```
Web/
  config.php            secrets (NOT in Git, outside the web root)
  config.sample.php     same keys with fake values (committed)
  public/               WEB ROOT - the only folder a browser can reach
    router.php          front controller: static files, CSRF check, routes, 404
    css/app.css         all styles (no inline styles)
    js/                 all JavaScript, including js/vendor/chart.umd.min.js
    images/
  php/                  all PHP logic (outside the web root)
    settings.php        teacher's fixed security values (one place)
    bootstrap.php       config, errors, DB, modules
    security.php        escaping, CSRF, headers, client IP
    validation.php      every registration rule and message
    otp.php lockout.php session.php captcha.php crypto.php mailer.php logger.php
    dashboard_data.php  read-only dashboard queries
    pages/              one file per page
    views/layout.php    header, footer, form helpers
  scripts/monitor.php   php scripts/monitor.php
  scripts/create_admin.php
  scripts/run_e2e.php   automated end-to-end test (test database only)
  scripts/run_requirements_e2e.php  checks every updated security value (test database only)
  scripts/build_demo_dump.php       builds database/boardmap_security_dump.sql (test data)
  scripts/lib/          shared helpers for the test scripts
  database/schema.sql, database/grants.sql
  database/boardmap_security_dump.sql   SQL dump deliverable: all tables, test data only
  storage/              logs, mail test inbox, backups (not in Git)
  legacy_boardmap_port/ the previous boarding-house PHP port, kept for reference, NOT served
```

## Run it

**1. Start MariaDB.** It listens on loopback port 3307 only. In PowerShell:

```
Start-Process -WindowStyle Hidden -FilePath 'C:\xampp\mysql\bin\mysqld.exe' -ArgumentList '--defaults-file=C:\Users\MyPc\Documents\BoardMap-Security\Web\.local_mysql\my.ini' -RedirectStandardError 'C:\Users\MyPc\Documents\BoardMap-Security\Web\storage\logs\mysqld-stderr.log' -RedirectStandardOutput 'C:\Users\MyPc\Documents\BoardMap-Security\Web\storage\logs\mysqld-stdout.log'
```

Always start it with the two `-Redirect...` options. Started hidden without them, MariaDB has no valid error output, and on 29 November 2026 a crash report was written into the system table files and damaged them (repaired; see `docs/TEST_REPORT.md`).

**2. Start PHP.** Run this from the `Web` folder:

```
C:\xampp\php\php.exe -S 127.0.0.1:8081 -t public public\router.php
```

**3. Open the app** at <http://127.0.0.1:8081/>.

**4. Create the administrator once.** The command prompts for the admin's details. On the first log-in the admin verifies the email with an OTP.

```
C:\xampp\php\php.exe scripts\create_admin.php
```

**5. Run the monitoring script:**

```
C:\xampp\php\php.exe scripts\monitor.php
```

**6. Run the automated end-to-end test (optional).** It drives the real pages
over HTTP against the test environment only: it empties `boardmap_security_test`
(never the live database), sends codes to `storage/mail_outbox` instead of a real
mailbox, and prints one PASS/FAIL line per check. Start the test server first
(`BMS_ENV=test`, port 8099, same command as step 2), then:

```
$env:BMS_ENV="test"
C:\xampp\php\php.exe scripts\run_e2e.php
C:\xampp\php\php.exe scripts\run_requirements_e2e.php
```

`run_requirements_e2e.php` checks every value from the teacher's updated
announcement (lengths, 15/30/60-second lockout, 10-in-10 IP block, 5-minute OTP,
15-minute idle timeout, 3 different questions) to the second.

**7. Rebuild the SQL dump (deliverable 16.2).** With the test server running:

```
$env:BMS_ENV="test"
C:\xampp\php\php.exe scripts\build_demo_dump.php
```

It empties the **test** database, fills it through the real application (5 users,
an admin, log-ins, password resets, lockouts, 5 IP blocks, monitoring flags),
checks that every table has at least 5 rows and writes
`database/boardmap_security_dump.sql`. It uses fictitious people, `@example.com`
addresses and documentation-only IP ranges, so the dump contains no personal data.

> **Avast:** add an exception for this `Web` folder first. Without it, Avast's behaviour shield quarantines `public/router.php` when the PHP server runs it. See `docs/TEST_REPORT.md`.

## Database

The application uses the **new** database `boardmap_security_v2`, created from `database/schema.sql` with the grants in `database/grants.sql`.

- The old database `boardmap_security` (2 users, 18 log rows) was **not changed**. It stays as an archive.
- A full dump of the old database was taken first: `storage/backups/boardmap_security_before_redesign_20261127.sql`.

The application account `boardmap_app` has DELETE only on the two listing tables (an owner may delete their own listing; PHP checks the owner). Everywhere else it has no DELETE, and only SELECT/INSERT on `activity_log` and `security_flags`.

### Boarding house listings (migration 001)

The listing feature adds two tables, `boarding_houses` and `boarding_house_photos`. On an existing database apply `database/migrations/001_boarding_house_listings.sql` (instructions at the top of the file): back up, run the file, then run the two GRANT lines. It only creates tables; nothing existing is changed. `database/schema.sql` and `database/grants.sql` already include them for a fresh install.

Uploaded photos are stored in `storage/uploads/listings/` (outside the web root, not in Git) and are served only through `/photo`.

### Migration 002 - two more system fields

`database/migrations/002_registration_system_fields.sql` adds `id_expiry_date` (Valid ID Expiration Date) and `affiliation` (School / Workplace / Business) to `users`. Both are required for new registrations; accounts made earlier show "Not provided" on My Profile. Back up first; no new grant is needed.

### Pages by role

| Role | Pages |
|---|---|
| Renter | `/account` (dashboard with search), `/listings` (browse, search, price and availability filters), `/listings/view?id=`, `/profile` |
| Boarding House Owner | `/account` (4 figures + rejected listings), `/owner/listings`, `/owner/listings/new`, `/owner/listings/edit?id=`, `/profile` |
| Administrator | `/admin` (6 figures), `/admin/approvals`, `/admin/listings`, `/admin/users` (view only), `/admin/dashboard` (Security Monitoring, handout section 13) |

The role is read from the database row of the signed-in user (`role = 'admin'`, otherwise `account_type`), never from a form. Listing states: pending -> approved / rejected; approved <-> unavailable (owner); any significant edit of an approved listing -> pending again.

To recreate the database on another machine (run as root):

```
mysql -u root -h 127.0.0.1 -P 3307 -e "CREATE DATABASE boardmap_security_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -h 127.0.0.1 -P 3307 boardmap_security_v2 < database/schema.sql
mysql -u root -h 127.0.0.1 -P 3307 < database/grants.sql
```

For the SQL dump the handout asks for (all tables, at least 5 test records):

```
C:\xampp\mysql\bin\mysqldump.exe -u root -h 127.0.0.1 -P 3307 boardmap_security_v2 > ..\docs\boardmap_security_v2_dump.sql
```

## Settings

Every timer and limit is defined in `php/settings.php`. The values are the teacher's updated ones:

- username 6–20 characters; password 8–64; names up to 50
- Forgot Password link after 2 failures
- lockout 15 / 30 / 60 seconds
- OTP 5 minutes
- idle timeout 15 minutes
- IP block: 10 failures in 10 minutes, blocked 10 minutes
- password history: last 3
- 3 different security questions, chosen by the user
