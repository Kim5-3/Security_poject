# BoardMap Security: System Proposal and Threat Model

**Scope.** This is an independent security-focused copy of the BoardMap Flutter and FastAPI application. It keeps the renter, owner, and administrator workflows while adding persistent authentication protections and administrative monitoring. It targets a separate PostgreSQL database named `boardmap_security_db`.

## Goals

- Enforce usernames of 6 to 20 characters, passwords of at least 8 characters, and name fields no longer than 50 characters.
- Protect sign-in from repeated account and IP-based guessing; show password recovery after two failures and lock accounts at failures 3/6/9 for 15/30/60 seconds.
- End inactive or revoked sessions on the server, not only in the client UI.
- Verify email ownership and require a login OTP before creating a session. Password recovery requires CAPTCHA, two of three enrolled favorite/family questions, and a one-use email OTP without disclosing whether an account exists.
- Give administrators a restricted view of security events, current blocks, and lockouts.
- Keep credentials and local machine state out of source control.

## System and trust boundaries

The Flutter client communicates with the FastAPI service over HTTP(S). The service validates input, verifies Argon2 password hashes, issues JWTs tied to database-backed sessions, and reads/writes PostgreSQL. SMTP is required for email verification, login OTP, recovery OTP, and security alerts. A reverse proxy is trusted only when its peer address is configured in `TRUSTED_PROXY_IPS`. The browser, request headers, and client-side timeout are untrusted.

```text
Flutter client ── bearer token ──> FastAPI ──> PostgreSQL
                                      │
                                      ├── SMTP verification, login OTP, recovery OTP, and security alert delivery
                                      └── trusted proxy only when explicitly configured
```

## Threats and controls

| Threat | Control in this copy | Remaining concern |
|---|---|---|
| Password guessing against an account | Persisted failure counters and escalating timed account lockouts | Tune thresholds to the handout and production traffic |
| Distributed or repeated attempts from one IP | Temporary IP block after a failure threshold; database persistence | Shared networks can cause collateral blocks; provide an admin review/unblock process |
| Forged forwarded IP headers | Ignore forwarded headers unless the direct peer is a configured trusted proxy | Deployment must configure the actual proxy CIDRs correctly |
| Stolen or stale bearer token | JWT includes session ID; server checks revocation and 15-minute idle timeout; absolute token lifetime is bounded | A valid stolen token remains usable until detection, expiry, or revocation |
| Password reuse after change | Password history stores password hashes and blocks reuse | History retention/purge policy needs an owner decision |
| OTP interception or replay | Short-lived, one-use, keyed OTP hash; attempt/rate limits; reset requires configured SMTP | Email account security and SMTP account security remain external dependencies |
| Account enumeration during recovery | Generic request response; availability/countdown is conveyed without confirming an account | SMTP operational status can still affect timing; review externally before production |
| Unauthorized security monitoring | Admin-only endpoint and role checks | Admin account provisioning and review are operational responsibilities |
| SQL injection or unsafe input | SQLAlchemy parameterized statements, Pydantic validation, bounded fields | Continue review when adding raw SQL or new endpoints |
| Data exposure in logs | No OTP values returned or logged; general event records use keyed subject/IP hashes | Active IP block records keep the raw IP for admin investigation |
| Sensitive support/listing information exposed as files | Existing private report attachments are outside public uploads and are checked by owner/admin | Back up and restrict filesystem permissions on private attachments |

## Data collected

The application stores account names, usernames, email, optional contact number, password hashes, profile photos, role, listings, favorites, inquiries, issue reports and their messages/attachments, notifications, and security events. During active IP blocking it stores the source IP for an administrator view; event records use HMAC-derived subject and IP identifiers. OTP records keep an HMAC, purpose, timestamps, and attempt count. See [Privacy Note](PRIVACY_NOTE.md).

## Decisions that depend on the course handout

The user supplied the required common settings and specified favorite/family authentication questions. The app currently offers favorite color, food, movie, hobby, school subject, school, family nickname, oldest sibling name, and childhood family city; users enroll three distinct questions and answer two during recovery. The screenshot did not include the exact Section 5 wording, so confirm these prompts against the handout before submission. IP blocks begin after 10 failures in 10 minutes across accounts; OTPs expire after 5 minutes and idle sessions after 15 minutes.

## Operational assumptions

- Apply Alembic migrations only to a dedicated security database. Check `DATABASE_URL` before every migration.
- Keep `AUTO_CREATE_TABLES=false` and use an application role separate from a database owner/migration role.
- Use HTTPS in deployment, a random secret of at least 32 characters, exact frontend CORS origins, and a restricted SMTP account.
- Empty `TRUSTED_PROXY_IPS` means direct-client mode.
- Establish a retention and deletion schedule for account, security, audit, and support data before production.

