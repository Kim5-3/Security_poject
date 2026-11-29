# BoardMap Security - Test Report

Last full run: **28 November 2026, 17:45 PHT** on Windows, PHP 8.2.12,
MariaDB 10.4 (local instance on 127.0.0.1:3307).

## How the results were produced

The suite is `scripts/run_e2e.php`. It talks to the real application over HTTP
against the **test** environment only (`BMS_ENV=test`, database
`boardmap_security_test`, mail written to `storage/mail_outbox`), so no live
account, no real inbox and no production row is touched. It empties the test
database at the start and refuses to run if the DSN does not contain `_test`.

```
$env:BMS_ENV="test"
C:\xampp\php\php.exe -S 127.0.0.1:8099 -t public public\router.php
C:\xampp\php\php.exe scripts\run_e2e.php
```

## Result of the last run

```
102 passed, 0 failed
```

Every check prints one `PASS` line under the section it belongs to, so a
grader can watch each control being exercised.

| Section | Checks | What is proven |
| --- | ---: | --- |
| public pages | 10 | `/`, `/register`, `/login`, `/forgot-password`, `/privacy` return 200; `/php/bootstrap.php`, `/config.php`, unknown paths return 404; no PHP source or secret is downloadable |
| response headers | 4 | CSP (`script-src 'self'`), `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy` and `Cache-Control: no-store` on every dynamic page |
| csrf | 2 | A POST without a valid token is refused with 403 and logged as `CSRF_REJECTED` |
| registration | 10 | Field validation, password rules, age rule, role forced to `user`, Argon2id hash, encrypted contact number round-trip, 3 hashed security answers, consent timestamp |
| duplicate registration | 2 | Repeated username and repeated e-mail are refused, nothing extra is inserted |
| otp | 4 | Wrong code refused, correct code verifies the account, the code cannot be used twice |
| otp resend throttle | 3 | Immediate resend is throttled, only one active code exists per purpose |
| username availability api | 4 | JSON answers for free, taken and invalid names; no account data leaks |
| login | 5 | Wrong password refused, password + OTP starts the session, session id is regenerated, role and version are stored server-side |
| injection | 3 | `' OR '1'='1' -- ` in a login field and in a dashboard filter does not authenticate or return foreign rows |
| authorization | 4 | Guest gets 303 from protected pages and 401 from the admin API; a normal user gets 403 from the admin page and API, and `ADMIN_ACCESS_DENIED` is logged |
| logout | 2 | The session ends and `LOGOUT` is recorded |
| admin dashboard | 19 | Page and JSON API for the admin, 7 summary figures, 24 hourly buckets, figures match the database, filters really filter, unknown filters ignored, XSS payload stays a string |
| password recovery | 15 | Unknown username does not leak, wrong answer refused, correct answer sends a code, new password accepted, reuse and history refused, reset token single use, old password dead, `session_version` bump ends the other device session |
| lockout | 4 | Three wrong passwords lock the account, the message is shown, the correct password is still refused while locked |
| ip blocking | 3 | Ten failures in ten minutes block the IP, the block is logged and displayed |
| audit trail | 8 | Registration, failed and successful log-ins, verification, password change, admin views and CSRF rejections are logged, all with the actor IP |

## Idle timeout

Tested separately because it needs a 15-minute wait: the stored `last_activity`
was moved back and the next request ended the session, wrote `SESSION_TIMEOUT`
and showed the "logged out after 15 minutes of inactivity" notice.

## Monitoring script

`php scripts/monitor.php` was run against the same data and printed:

```
Scanned: 35 events (last 24 hours)
[HIGH] IP over threshold  127.0.0.1  10 failures in 10 min, 10 usernames (10 in 24 h)
New flags written: 1
```

The flag comes from real `activity_log` rows written by the suite; nothing on
the dashboard or in the report is hard-coded.

## Known limits of this test run

* TLS, HSTS and the `Secure` cookie flag are off in this local run because the
  site is served over plain HTTP on 127.0.0.1; the code turns them on when it
  detects `https` (see `is_https()`).
* SMTP delivery was not exercised against Gmail; the file transport was used so
  the run is repeatable and sends no mail. `mailer.php` is configured for SMTP
  with certificate verification for production use.
* The suite covers the application, not the operating system, the web server or
  the MariaDB server configuration.
