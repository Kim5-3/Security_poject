# BoardMap Security — System Proposal (Appendix A)

**DRAFT for Checkpoint 1.** Print this page, complete the open items, and have it signed. The handout (section 2.1) requires the signed form before the registration form is graded.

| | |
|---|---|
| **Student** | Kim L. Embarace |
| **System name (prospect name)** | BoardMap Security |
| **Who uses it** | Renters (students and workers) looking for a boarding house in Cabadbaran City, and boarding-house owners who list rooms. An administrator monitors security. |
| **What it stores** | Each account holder's full name, birthdate and age, home address, email, username, password (hashed), three security questions with hashed answers, contact number (encrypted), account type, valid ID expiration date and school / workplace / business. Owners' boarding house listings (name, address, price, rooms, amenities, rules, contact, photos). It also keeps the security activity log of log-ins, failures and lockouts. |
| **Why accounts need protecting** | The records are personal information under RA 10173 (name, birthdate, address, phone, email). A taken-over account could expose where a renter lives and how to reach them, or let someone impersonate a boarding-house owner and collect deposits from renters. |
| **Sensitive field to encrypt (protection 13)** | Contact Number. AES-256-GCM, random IV, key in `config.php`. It is decrypted only to show it to its owner. |

## System fields (at least four, three different kinds)

| Field name | Kind | Required? | Rule | Error message | Status |
|---|---|---|---|---|---|
| Contact Number | formatted number | Required | 11 digits, starting with `09`; encrypted at rest | Contact number must be 11 digits and start with 09. | Built |
| Account Type | dropdown | Required | One of: Renter, Boarding House Owner. Any other value is rejected by the server. | Please select a valid account type. | Built |
| Valid ID Expiration Date | date | Required | A real calendar date; not in the past (the ID must not be expired); at most 15 years from today | Valid ID Expiration Date is required. / Please enter a valid date for the Valid ID Expiration Date. / Your valid ID is already expired. Please use an ID that has not expired. / Valid ID Expiration Date cannot be more than 15 years from today. | Built |
| School / Workplace / Business | free text | Required | 2-100 characters; letters, numbers, spaces and . , ' & ( ) / - ; must contain a letter | School / Workplace / Business is required. / School / Workplace / Business must be 2 to 100 characters. / School / Workplace / Business may only use letters, numbers, spaces and . , ' & ( ) / - | Built |

Four system fields of four kinds: formatted number, dropdown, date and free text.

**Why these two.** A renter or owner with a valid (not expired) ID can be identified if a dispute or scam happens, and School / Workplace / Business helps owners know who is asking for a room (a student of a nearby school, a worker, or another business).

## Instructor's decision

☐ Approved      ☐ Revise and resubmit

Signature and date: ______________________________
