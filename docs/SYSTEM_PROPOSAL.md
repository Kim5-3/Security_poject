# BoardMap Security — System Proposal (Appendix A)

**DRAFT for Checkpoint 1.** Print this page, complete the open items, and have it signed. The handout (section 2.1) requires the signed form before the registration form is graded.

| | |
|---|---|
| **Student** | Kim L. Embarace |
| **System name (prospect name)** | BoardMap Security |
| **Who uses it** | Renters (students and workers) looking for a boarding house in Cabadbaran City, and boarding-house owners who list rooms. An administrator monitors security. |
| **What it stores** | Each account holder's full name, birthdate and age, home address, email, username, password (hashed), three security questions with hashed answers, contact number (encrypted) and account type. It also keeps the security activity log of log-ins, failures and lockouts. |
| **Why accounts need protecting** | The records are personal information under RA 10173 (name, birthdate, address, phone, email). A taken-over account could expose where a renter lives and how to reach them, or let someone impersonate a boarding-house owner and collect deposits from renters. |
| **Sensitive field to encrypt (protection 13)** | Contact Number. AES-256-GCM, random IV, key in `config.php`. It is decrypted only to show it to its owner. |

## System fields (at least four, three different kinds)

| Field name | Kind | Required? | Rule | Error message | Status |
|---|---|---|---|---|---|
| Contact Number | formatted number | Required | 11 digits, starting with `09`; encrypted at rest | Contact number must be 11 digits and start with 09. | Built |
| Account Type | dropdown | Required | One of: Renter, Boarding House Owner. Any other value is rejected by the server. | Please select a valid account type. | Built |
| *(to decide)* | e.g. date | | | | **Not built** |
| *(to decide)* | e.g. free text | | | | **Not built** |

**Open item.** The handout asks for at least four system fields of at least three kinds. Only two exist today: a formatted number and a dropdown. Two more must be agreed with the instructor (for example, a date and a free-text field) and then built with their own browser and server validation, error messages, Privacy Note entries and Error Message Mapping rows.

## Instructor's decision

☐ Approved      ☐ Revise and resubmit

Signature and date: ______________________________
