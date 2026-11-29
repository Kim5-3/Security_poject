# Validation and Error Map

| Input/control | Rule | Expected user-facing behavior |
|---|---|---|
| First/last name | Required; maximum 50 characters | Inline field error; backend rejects invalid input |
| Middle name | Optional; maximum 50 characters | Blank values normalize to absent; over-limit value is rejected |
| Username | Required; 6–20 characters using letters, digits, dot, underscore, or hyphen | Inline format/length error; duplicate username is rejected |
| Email | Required for registration; valid address; maximum 254 characters | Inline validation; duplicate email is rejected |
| Password | 8–128 characters; stored as Argon2 hash | Inline validation; backend independently enforces bounds |
| Password confirmation | Must match password | Inline mismatch error; submission blocked |
| Contact number | Required for account registration; normalized and length/format checked | Inline error; backend validation is authoritative |
| Terms agreement | Required before registration | Submission is blocked and a short notice is shown |
| Login identifier/password | Both required; single-use CAPTCHA must be solved first | Inline required errors; invalid credentials use a generic sign-in error |
| Email verification/login OTP | Six digits, one use, five-minute expiry | No session until email is verified and login OTP succeeds |
| Security questions | Three distinct selections at registration; two correct answers for recovery | Recovery challenge expires and failed answers count toward lockout/IP limits |
| Account lockout | Lockout tiers start at 3, 6, and 9 failures for 15, 30, and 60 seconds; Forgot Password appears after 2 failures | API returns remaining wait time; UI shows countdown and disables login while active |
| IP block | Repeated failures from one source trigger a temporary block | Request receives a generic access-denied response; admin monitor records the block |
| Password recovery | CAPTCHA, two of three saved security answers, then email OTP | Generic response; keyed answer hashes and single-use recovery grant; OTP is never returned by API |
| Reset OTP | Six digits, expires after five minutes, one use, bounded attempts | Invalid/expired codes show an error; code is never returned by API |
| Password history | New password must not match the configured prior hashes | Backend rejects reuse; UI shows the returned policy error |
| Idle session | No activity for 15 minutes | Client redirects to login; protected API calls also reject an idle/revoked session |

HTTP `422` means field validation failed; `401` means authentication failed; `403` means access is not allowed or the source is blocked; `409` means a unique account value conflicts; `429` means a rate/cooldown limit; `503` means reset delivery is unavailable. Server responses avoid exposing whether an account exists during reset.

Exact strings can be refined when the official course requirements are available. Backend Pydantic error text may be translated by the Flutter form; never rely on client validation alone.

