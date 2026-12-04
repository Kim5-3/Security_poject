# BoardMap Security — Test Report

**Last full run: 29 November 2026** on Windows, PHP 8.2.12, MariaDB 10.4.32 (local instance on 127.0.0.1:3307).

| Suite | What it covers | Result |
|---|---|---|
| `Web/scripts/run_e2e.php` | Pages, CSRF, registration, OTP, log-in, header rules, authorization, SQL injection, XSS, security headers, dashboard and its JSON endpoint, recovery and Change Password, lockout (unknown usernames not counted), IP blocking, audit trail | **124 passed, 0 failed** |
| `Web/scripts/run_requirements_e2e.php` | Every value from the teacher's updated announcement, tested to the second, the fixes from the 29 November compliance audit, the two new system fields (SF1-SF8) and monitoring pattern 4, off-hours log-in (M4, M4b) | **57 passed, 0 failed** |
| `Web/scripts/run_listings_e2e.php` | Boarding house listings: the three role dashboards, role restrictions, submit / reject / resubmit / approve, edits of live listings, other owners, malicious uploads, CSRF, search and filters, SQL injection, XSS, admin pages, delete, logout | **106 passed, 0 failed** |
| `php -l` on every PHP file in `php/`, `public/` and `scripts/` | Syntax | No errors |
| `node --check` on every file in `public/js/` | Syntax | No errors |

Both suites drive the real application over HTTP, like a browser does. They use only the **test** environment: `BMS_ENV=test`, the `boardmap_security_test` database, and mail written to `Web/storage/mail_outbox`. Both refuse to run if the database name does not contain `_test`.

## How to run

```
# Terminal 1, from Web/
$env:BMS_ENV="test"
C:\xampp\php\php.exe -S 127.0.0.1:8099 -t public public\router.php

# Terminal 2, from Web/
$env:BMS_ENV="test"
C:\xampp\php\php.exe scripts\run_e2e.php
C:\xampp\php\php.exe scripts\run_requirements_e2e.php
C:\xampp\php\php.exe scripts\run_listings_e2e.php
```

The exit code is 0 when every check passes and 1 when any check fails. `run_e2e.php` empties the test database first. `run_requirements_e2e.php` adds to it.

## Updated security settings, verified

The requirements suite does not wait 5 or 15 minutes. It moves the stored timestamps back to simulate the waiting period. It also checks the stored durations to the second.

| Requirement | Test | Result |
|---|---|---|
| Username 6–20 characters | 5 and 21 characters refused; 6 or more accepted (T1, T2, T1b) | Pass |
| Password at least 8 characters | 7 characters refused (T3) | Pass |
| Name fields at most 50 characters | 51 refused, exactly 50 accepted (T4, T4b) | Pass |
| Duplicate username | Refused, including in a different case (T5, T5b) | Pass |
| Passwords and answers hashed | Argon2id; plain text never stored (S-hash, S-ans) | Pass |
| Forgot Password after 2 failures | Not shown after 1, shown after 2 (T6a, T7) | Pass |
| Lockout 3 → 15 s, 6 → 30 s, 9 → 60 s | Stored lock lengths are exactly 15, 30 and 60 s; tiers 1–3 logged once each (T8, T9a, T9b, T9c) | Pass |
| Lock cannot be bypassed | Correct password refused while locked; new cookie jar still locked; attempts while locked not counted (T10, T10b, T10c, T10d) | Pass |
| Success resets the counter | Password + OTP sets the failure count back to 0 (T-reset) | Pass |
| IP block: 10 failures in 10 min, any account | 9 failures across 9 usernames: no block. The 10th blocks for exactly 600 s; a new username is still refused; failures older than 10 min are not counted (T11a, T11, T11b, T11c) | Pass |
| OTP expires after 5 minutes | Stored window exactly 300 s; correct code refused after expiry (T12a, T13) | Pass |
| OTP single use, 3 wrong cancel it | A used code is refused; after 3 wrong entries the right code fails (T14, T14b) | Pass |
| 3 different questions from the Section 5 bank | Duplicate, out-of-bank and skipped questions refused; chosen questions saved (T15, T16, T16b, T16c) | Pass |
| Idle timeout 15 minutes | Idle 14 min: still logged in. Idle 15 min: logged out, sent to log-in, `SESSION_TIMEOUT` logged; keep-alive and admin JSON API refuse afterwards (T17a, T17, T17c, T18, T18b) | Pass |

## Fixes from the 29 November compliance audit, verified

| Issue | Fix | Test |
|---|---|---|
| OTP window could be 299 s (hashing pushed `created_at` into the next second) | One clock reading for `created_at` and `expires_at`. Lock and IP-block times are fixed the same way. | T12a, stable over 4 runs |
| Forgot Password countdown read "0:12 seconds" | Shows m:ss and drains from the full lock length | H6 |
| Typing on a page did not count as activity for the idle timer | Activity sends a throttled keep-alive (at most once a minute), so the **server** timer resets | Checked in headless Chrome: no keep-alive in the first minute; one keep-alive (HTTP 200) after a key press; server `last_activity` moved forward |
| Username availability API could be used to harvest usernames | Per-IP limit: 30 checks per 5 minutes, then HTTP 429. Survives new cookies. | I9, I9b |
| Validation limits repeated as fixed numbers in JavaScript | The page receives them from `settings.php` as `data-*` attributes | A13 |
| Footer owner | `copyright_owner` set to the student's name | K10 |
| App database account still had full rights on the old `boardmap_security` database | Rights revoked; the account can only use `boardmap_security_v2` (and the test database) | `SHOW GRANTS` |

## SQL dump

`Web/database/boardmap_security_dump.sql` is generated by `Web/scripts/build_demo_dump.php` through the real application. Every table has at least 5 rows:

| users | auth_answers | otp_codes | login_state | ip_blocks | password_history | password_resets | activity_log | security_flags |
|---|---|---|---|---|---|---|---|---|
| 6 | 15 | 21 | 56 | 5 | 11 | 5 | 174 | 11 |

Listings: `boarding_houses` 6 (4 approved, 1 rejected with a reason, 1 pending) and `boarding_house_photos` 8, submitted and reviewed through the real pages.

It was checked as follows:

- **No secrets:** no value from `config.php` or `config.test.php` appears in it.
- **No real people:** every email address is `@example.com`, and no live account is included.
- **It loads:** it imports cleanly into an empty database.

## Not covered automatically

- **Real SMTP delivery to Gmail.** The suites use the file mail transport. Send one real OTP and one alert email by hand before the demo.
- **Monitoring pattern 4 (off-hours log-in, 12:00-5:00 AM)** is now tested: a log-in recorded at 2:30 AM is flagged by `scripts/monitor.php` and one at 6:00 AM is not (M4, M4b). It has not happened on the live site yet.

## Database repair, 29 November 2026

While adding the listing tables, a GRANT failed with an Aria checksum error. Cause: an earlier crash had damaged MariaDB's own system tables (`mysql.db`, `mysql.func`, `mysql.roles_mapping`, `mysql.time_zone_name`, `mysql.index_stats`, the `mysql.global_priv` index, and the InnoDB table `mysql.transaction_registry`). The server had been started hidden without a valid error output, so each crash report was written into an open table file, and checking a damaged table crashed the server again.

Fix: the system folder and the stale Aria log were backed up in `storage/backups/`; tables holding only defaults were restored from XAMPP's clean copies; `global_priv` (6 accounts) and `tables_priv` (the app's grants) were rebuilt from their own data; `transaction_registry` (not used by this project) was recreated; and the README start command now redirects the error output. Result: `mysqlcheck --check --extended --all-databases` reports every table OK, and the live data matches the backup taken before the migration (2 users, 31 log rows).
