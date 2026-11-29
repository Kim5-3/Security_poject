# BoardMap Security — Privacy Note (RA 10173)

This note lists which registration fields are **personal information (PI)** or **sensitive personal information (SPI)** under the Data Privacy Act of 2012 (Republic Act No. 10173), why each is needed, and how each is protected.

- **PI** (Sec. 3(g)): information from which a person's identity can be determined.
- **SPI** (Sec. 3(l)): includes age, government-issued identifiers, and similar categories.

| Field | Classification | Why it is needed | Protection |
|---|---|---|---|
| ID Number | PI (unique identifier) | Primary key that identifies the account | Access-controlled; shown only to its owner |
| First, Middle, Family Name, Extension | PI | Identify the person and address them correctly | Shown only to the owner |
| Birthdate | PI | Proves the user is at least 18 | Shown only to the owner |
| Age | **SPI** (Sec. 3(l)(1): age) | Required age check (18+); calculated by the server | Derived from birthdate; never trusted from the browser |
| Address (purok/street, barangay, city, province, country, ZIP) | PI | Identity, and matching renters with boarding houses in the same area | Shown only to the owner |
| Email | PI | Delivery of OTPs and security alerts; must be a real inbox | Shown masked on the OTP page; full value only to the owner |
| Username | PI (online identifier) | Log-in name | Unique; public only as typed at log-in |
| Password | Credential | Authentication | Argon2id hash; never stored or logged in plain text |
| Security questions and answers | PI / credential (personal facts) | Account recovery | Answers hashed (Argon2id); never displayed |
| Contact Number (system field) | PI | Lets renters and boarding-house owners contact each other | **Encrypted with AES-256-GCM**; decrypted only for its owner |
| Account Type (system field) | PI (low risk) | Separates renters from boarding-house owners | Validated against an allow-list |
| Privacy consent date and time | Record of consent | Proof of consent (Sec. 12(a)) | Stored with the account |
| Security log: IP address, browser/device, username typed, time | PI (online identifiers) | Detecting and stopping attacks, alerting the owner (legitimate interest, Sec. 12(f)) | Admin-only, read-only dashboard; every view is logged; append-only |

## Data minimisation

- The form collects only the core fields required by the handout plus four BoardMap fields.
- Two of the four BoardMap fields are optional.
- No photos, government ID images or payment data are collected.

## Retention

- **Accounts:** kept while active, plus up to 1 year after a closure request.
- **Security log:** kept for 1 year.
- **OTP codes:** become useless after 5 minutes.

These periods are stated in the public Privacy Notice at `/privacy`.

## Contact

The Privacy Notice names the system's email address for privacy requests and points to the National Privacy Commission (privacy.gov.ph).

*This is a coursework privacy note, not a legal compliance certification.*
