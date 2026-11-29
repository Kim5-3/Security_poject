# Local Demo Accounts

This document describes local-only seed identities for the accompanying disposable SQL dump. They use reserved `.test` email addresses and do not have working inboxes. The seed marks these local-only accounts as email-verified, but login still requires a one-time code sent by email, so they cannot complete sign-in unless SMTP is configured to route these addresses to a test inbox. They are not real users, and the SQL dump does not prove email ownership or provide production-ready administrator credentials.

| Role | Username | Email | Local demo password |
|---|---|---|---|
| Administrator | `boardmap_admin` | `admin@boardmap.test` | `BoardMapDemo!2026` |
| Renter | `boardmap_renter` | `renter@boardmap.test` | `BoardMapDemo!2026` |
| Owner | `boardmap_owner` | `owner@boardmap.test` | `BoardMapDemo!2026` |

Use these accounts only in an isolated database with no public network access. Change or remove them before any shared deployment. To create a real administrator, run `python create_admin.py` after migrations and provide an institution-controlled email address and a unique password. Reset email cannot work until SMTP is configured.

The instructor requires accessible inboxes for final test identities. None were provided with this copy, so these demo addresses cannot satisfy that requirement.

