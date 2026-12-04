# Development Journal

Appendix C: one entry per week. Commit counts come from Git. Weeks 1 and 2 are in the original project repository (`Kim5-3/Boardmap_Project`); weeks 3 and 4 are mostly in this repository (`Kim5-3/Security_poject`).

## Week 1

- **Week / dates:** Week 1, 12–18 October 2026
- **What I built this week:** I started BoardMap as a Flutter web project on GitHub. I made the first log-in and registration screens on a separate branch (`feature/login-register`) and merged it into `main` with a pull request. Then I reorganized the repository into a `Frontend/` folder for the Flutter app and a `Backend/` folder for the server.
- **Where I got stuck:** I created the repository on GitHub first, so my local `main` and the GitHub `main` had different first commits and I could not push. The Flutter project was also sitting at the root of the repository, so there was no clean place to put the backend.
- **How I solved it:** I pulled GitHub's `main` and merged it into my local branch, then pushed. I moved the Flutter app into `Frontend/boardmap_project` and made a separate `Backend/` folder. I kept new features on a branch and merged them with a pull request, so I could check the changes before they reached `main`.
- **What I learned about security:** The log-in and registration forms are the front door of the system, so they decide who gets in. I also learned that anything pushed to GitHub stays in the history, so passwords and keys must never be committed. They belong in files listed in `.gitignore`.
- **Commits this week (count):** 6

## Week 2

- **Week / dates:** Week 2, 19–25 October 2026
- **What I built this week:** I added the report form, separate home screens for renters and boarding-house owners, a sign-up screen, a city map panel and a boarding-house data model. I also reworked the log-in screen and added loading and error states so the user can see what is happening.
- **Where I got stuck:** The log-in screen grew too big to manage (more than a thousand lines changed in one file). Renters and owners also needed different screens after logging in.
- **How I solved it:** I split the home page into `renter_home_screen` and `owner_home_screen`, and moved repeated parts into shared widgets (`app_button`, `app_text_field`, `city_background`).
- **What I learned about security:** Checks in the app screen are only there to help the user. Anyone can skip the screen and send a request straight to the server, so the server has to check everything again, including which account type the user is allowed to have.
- **Commits this week (count):** 1

## Week 3

- **Week / dates:** Week 3, 23–29 November 2026
- **What I built this week:** I made an independent copy, BoardMap Security, so the original project stays untouched. I first added the security controls to the Flutter/FastAPI version, then rebuilt the system in PHP and MySQL (XAMPP). That version has validated registration, Argon2id password hashing, email OTP, CAPTCHA, three security questions, tiered lockout (15 s, 30 s, 60 s), IP blocking, CSRF tokens, an idle timeout, an AES-256-GCM encrypted contact number, an activity log and an admin Security Monitoring dashboard. I also added the boarding-house listings with admin approval, the Valid ID Expiration Date and School / Workplace / Business fields, the end-to-end test suite and all the documents (threat model, design decisions, privacy note, error mapping, test report, proposal).
- **Where I got stuck:** (1) The local PostgreSQL database had no admin password I could use, so the Flutter/FastAPI version could not run properly. (2) While I was adding the listing tables, a `GRANT` failed with an Aria checksum error: an earlier crash had damaged MariaDB's own system tables. (3) The registration page overflowed on phone-sized screens.
- **How I solved it:** (1) I moved the project to PHP and MySQL on XAMPP and removed the old Flutter/FastAPI copy. (2) I backed up the MySQL system folder, restored the tables that hold only defaults from XAMPP's clean copies, and rebuilt the user and grant tables from their own data. `mysqlcheck` then reported every table OK, and the data matched the backup. (3) I fixed the layout and checked it at phone, tablet and desktop widths.
- **What I learned about security:** Each control stops a different attack. Hashing protects passwords if the database leaks, OTP stops someone who only knows the password, lockout and IP blocking slow down guessing, and CSRF tokens stop forged requests. The application's database user should get only the rights it needs (least privilege). Backups matter too: availability is part of security.
- **Commits this week (count):** 19 (1 in the original repository, 18 in this one)

## Week 4

- **Week / dates:** Week 4, 30 November – 6 December 2026
- **What I built this week:** I corrected the documents (database DELETE rights, the My Profile page name, data minimisation). I kept the printable submission PDF out of the public repository because it lists the test accounts' email addresses. I checked the system against the handout again: the lockout counter now counts only registered usernames, the log-in page shows "attempts left" for the typed name only, I turned registration into a step-by-step form with Back and Next, and set the idle timeout to 15 minutes with a one-minute countdown warning. The end-to-end suite grew from 115 to 124 passing checks.
- **Where I got stuck:** I had to decide what to do when someone types a username that does not exist. Counting it locked "accounts" that were not real, but not counting it can hint that a name is not registered. I also nearly published my own test-account emails, because the repository is public.
- **How I solved it:** Unknown usernames still get the same message, "Invalid username or password.", and are still logged and counted toward the IP limit, so guessing many names is blocked. I wrote this trade-off down in the design decisions and the threat model, and added tests for it. I listed the PDF in `.gitignore`.
- **What I learned about security:** Security choices are often trade-offs, so I have to write down why I chose one side. A public repository counts as publishing, so even test data can be personal information under RA 10173.
- **Commits this week (count):** 13

## Working notes

### 2026-11-25

- Continued work only in the independent `BoardMap-Security` repository; confirmed the original project copy was not edited.
- Added persistent login failure tracking, progressive account lockouts, IP blocking, trusted-proxy parsing, session idle/revocation checks, password history, OTP reset storage/delivery, security audit records, and an admin monitoring screen.
- Tightened account field validation and added backend security-control tests.
- Updated the landing-page theme and made its header/feature cards responsive after the widget suite identified phone-width overflow. Corrected the registration widget test to pump the frame after selecting an account role.
- Verification (2026-11-25): Flutter analyze passed, all five Flutter widget tests passed, and backend pytest passed all 38 tests with one upstream Starlette deprecation warning.
- Added the project proposal/threat model, privacy note, field/error map, demo-account note, test report, and generated PostgreSQL schema/seed dump. Created an ignored local `.env` with a fresh secret; the dedicated DB password remains a placeholder because no PostgreSQL admin credential was provided.
- Applied the user-supplied common security values and added email verification, login OTP, single-use visual text CAPTCHA with a crossing slash and copy instructions, favorite/family question enrollment and recovery, and per-tier security email alerts. The screenshot specified the question category but omitted the exact Section 5 bank; prompt wording remains to be compared with the handout.


- Updated the login and recovery CAPTCHA to display distorted text with a diagonal slash; answer remains stored server-side as a keyed hash.
- Registration follow-up: synchronized visible favorite color/hobby/school question IDs, added a server/client regression check for unique IDs, made missing SMTP fail before account creation, and surfaced database errors on CAPTCHA reload.
