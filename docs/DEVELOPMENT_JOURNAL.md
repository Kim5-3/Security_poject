# Development Journal

## 2026-11-25

- Continued work only in the independent `BoardMap-Security` repository; confirmed the original project copy was not edited.
- Added persistent login failure tracking, progressive account lockouts, IP blocking, trusted-proxy parsing, session idle/revocation checks, password history, OTP reset storage/delivery, security audit records, and an admin monitoring screen.
- Tightened account field validation and added backend security-control tests.
- Updated the landing-page theme and made its header/feature cards responsive after the widget suite identified phone-width overflow. Corrected the registration widget test to pump the frame after selecting an account role.
- Verification (2026-11-25): Flutter analyze passed, all five Flutter widget tests passed, and backend pytest passed all 38 tests with one upstream Starlette deprecation warning.
- Added the project proposal/threat model, privacy note, field/error map, demo-account note, test report, and generated PostgreSQL schema/seed dump. Created an ignored local `.env` with a fresh secret; the dedicated DB password remains a placeholder because no PostgreSQL admin credential was provided.
- Applied the user-supplied common security values and added email verification, login OTP, single-use visual text CAPTCHA with a crossing slash and copy instructions, favorite/family question enrollment and recovery, and per-tier security email alerts. The screenshot specified the question category but omitted the exact Section 5 bank; prompt wording remains to be compared with the handout.


- Updated the login and recovery CAPTCHA to display distorted text with a diagonal slash; answer remains stored server-side as a keyed hash.
- Registration follow-up: synchronized visible favorite color/hobby/school question IDs, added a server/client regression check for unique IDs, made missing SMTP fail before account creation, and surfaced database errors on CAPTCHA reload.
