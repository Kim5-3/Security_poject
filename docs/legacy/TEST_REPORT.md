# Test Report

## Flutter

- `flutter analyze --no-pub`: passed with no issues (2026-11-25).
- `flutter test --no-pub`: passed, all 5 widget tests (2026-11-25).

## Backend

The security-control tests cover field limits, password history, progressive lockouts and alerts, IP counting, proxy handling, idle sessions, OTP behavior, CAPTCHA, email verification, login OTP, and recovery-question gating.

- `Backend/.venv/Scripts/python.exe -m pytest -q`: 40 passed; one upstream Starlette `TestClient` deprecation warning (2026-11-25).
- `alembic upgrade head` — all eight revisions passed against a disposable SQLite verification database. The required security tables were confirmed present.
- Full PostgreSQL migration/import was not run because the local PostgreSQL service requires an admin password that was unavailable. The offline PostgreSQL schema/seed dump is marked at Alembic head; it still needs import verification on PostgreSQL.

## Limits

Widget tests do not exercise a live PostgreSQL server, external SMTP delivery, proxy deployment, or production browser HTTPS. SMTP is not configured in the local example. Question recovery is implemented using the favorite/family category provided by the user. The screenshot did not include exact Section 5 wording.

