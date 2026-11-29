# Privacy Note

This is a project-level data inventory and handling note for BoardMap Security, not a legal compliance certification. The application is intended for coursework and local demonstration until deployment safeguards and institutional requirements are reviewed.

## Data in the application

- **Account data:** first/middle/last name combined for display, username, email, role, password hash, optional contact number, profile-photo path and image.
- **Property data:** owner, property name and location, description, rent, room availability/type, amenities, rules, safety and utility details, optional campus distance and map coordinates, status, and listing images.
- **Interactions:** favorites, renter inquiries and owner replies, issue-report descriptions, report messages, optional report attachments, and in-app notifications. Free text and attachments may contain information users did not intend to disclose publicly.
- **Security data:** keyed hashes of three selected favorite/family question answers; hashed password history; keyed OTP values with purpose/expiry/attempt metadata; keyed account and IP identifiers in activity records; lockout counters; active IP blocks with the IP value; and database session activity/revocation times.

Users choose three distinct favorite/family questions during registration. Answers are normalized and stored only as keyed hashes; raw answers are not retained or displayed. Recovery asks two of the enrolled questions and still requires email OTP. The screenshot provided the category but not the exact Section 5 list, so the current question wording must be checked against the handout.

## Use and access

Account and security data support authentication, lockout, recovery, and audit. Listing data supports search and owner management. Renters and owners access their own reports and related attachments; administrators have support and security review capabilities. Public endpoints expose approved listing information. Do not place private contact data in public listing descriptions.

## Storage and safeguards

Passwords use Argon2 hashes. Reset OTPs and security subject identifiers use keyed HMACs. Active IP block rows retain IP addresses to support administrator investigation. Report attachments are configured outside the public uploads folder. Configure filesystem and database access for least privilege, use HTTPS outside local development, and keep SMTP credentials and JWT secrets in an untracked local `.env` or deployment secret store.

## Retention, deletion, and user requests

There is no automated retention or purge job for security events, expired OTP records, password history, or account data in this copy. The application does not currently provide a self-service export or account deletion workflow. Before real users are onboarded, the project owner must set retention periods, define account closure/deletion handling, and document how privacy requests will be received and fulfilled.

## Philippine privacy reference

The Philippine Data Privacy Act is Republic Act No. 10173. Consult the [Official Gazette text](https://officialgazette.gov.ph/2012/08/15/republic-act-no-10173/) and the National Privacy Commission's [Data Privacy Act page](https://privacy.gov.ph/Data-Privacy-Act/) and [Implementing Rules and Regulations](https://privacy.gov.ph/wp-content/uploads/2023/06/IRR_RA-10173-as-amended.pdf) with the institution's privacy officer or qualified counsel. This note does not determine the project's legal role, lawful basis, or compliance status.

