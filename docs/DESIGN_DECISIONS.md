# BoardMap Security — Design Decisions

IT 107 Information Assurance and Security 1 · Final Laboratory Project

This document answers every **"Your call"** box in the student handout. Each answer gives the decision and the reason for it.

## Security settings (teacher's updated announcement)

These values replace the D1/D2 seed formulas in handout section 2.2. They are defined once, in [`Web/php/settings.php`](../Web/php/settings.php).

| Parameter | Value |
|---|---|
| Username length | 6–20 characters |
| Password length | 8–64 characters |
| Maximum length of each name field | 50 characters |
| Failed log-ins before "Forgot Password? Reset Here" appears | 2 |
| Lockout tier 1 | 3 consecutive failures → 15 seconds |
| Lockout tier 2 | 6 consecutive failures → 30 seconds |
| Lockout tier 3 | 9 consecutive failures → 60 seconds |
| OTP expiry | 5 minutes |
| Idle session timeout | 15 minutes (warning 1 minute before) |
| IP block | 10 failures in 10 minutes, any accounts → blocked for 10 minutes |
| Password history | last 3 passwords |
| Authentication questions | the user chooses 3 **different** questions from the Section 5 bank (Q1–Q8) |

---

## 1. Password hashing algorithm (handout 4.4)

**Decision.** Passwords are hashed with `password_hash($password, PASSWORD_ARGON2ID)` and checked with `password_verify()`. The PHP defaults are used: 64 MB memory, 4 iterations, 1 thread.

**Reason.**
- Argon2id is the current recommendation for password storage (it won the Password Hashing Competition).
- It is deliberately slow and memory-hard. On this laptop one check takes about 0.45 seconds, which is unnoticeable for a person logging in. An attacker with a stolen database could only try a few guesses per second per core, and graphics-card cracking is expensive because of the memory cost.
- PHP adds a random salt automatically, so two users with the same password get different hashes.
- I chose it over bcrypt because bcrypt silently ignores everything after 72 bytes. Our limit is 64 characters, but Filipino names and symbols can be multi-byte, so a 64-character password could exceed 72 bytes.

## 2. What makes a password Weak, Medium or Strong (handout 4.9)

The same rules are implemented in PHP (`password_strength()` in [`validation.php`](../Web/php/validation.php)) and in JavaScript ([`password-meter.js`](../Web/public/js/password-meter.js)). The "character types" are: lower case, upper case, digit, symbol.

| Level | Rule | Accepted? |
|---|---|---|
| **Weak** | Fewer than 8 characters, **or** fewer than 3 character types, **or** it contains the username, **or** it contains a very common word (`password`, `qwerty`, `12345`, `boardmap`, `admin`, `letmein`) | **No** |
| **Medium** | At least 8 characters and 3 of the 4 types | Yes |
| **Strong** | At least 12 characters and all 4 types | Yes |

**Reason.**
- Length matters most: every extra character multiplies the number of guesses an attacker needs.
- Requiring 3 types makes the alphabet larger.
- Passwords that contain the username or a common word are the first things guessing tools try, so they are always Weak, however long they are.
- The meter is only a guide. The server makes the real decision, so turning off JavaScript does not let a weak password through.

## 3. Why security answers are hashed (handout section 5)

**Decision.** Each answer is trimmed and lower-cased, then hashed with `password_hash()` (Argon2id). At recovery, the typed answer is normalized the same way and checked with `password_verify()`. Lower-casing means "Bantay" and "bantay" both match.

**Reason.**
- A security answer works like a second password: anyone who knows it can start a password reset.
- Answers are also personal facts (a mother's maiden name, a first school), and people often reuse them on other websites.
- If answers were stored as plain text, one database leak would expose them, and an attacker could reset accounts here and on other sites. A hash cannot be reversed, so a leaked database reveals nothing.
- We never need to read an answer back; we only compare. Hashing is therefore the correct tool, not encryption.

## 4. Does a failed CAPTCHA count as a failed log-in? (handout section 7)

**Decision: No.** A wrong or missing CAPTCHA is refused and logged as `CAPTCHA_FAILED`, but it does not add to the account's lockout counter or to the IP-block counter.

**Reason.**
- The CAPTCHA is checked **before** the password. A CAPTCHA failure therefore says nothing about whether the attacker knows the password, so no password guess has been "spent".
- If CAPTCHA failures counted, anyone could lock a victim out without even trying a password, just by sending bad CAPTCHAs for the victim's username. That makes denial of service easy.
- Automated attacks are still stopped: a bot that cannot solve the CAPTCHA never reaches the password check. Its attempts are visible on the dashboard through `CAPTCHA_FAILED` events.

## 5. Is "disabling the back button" enough? (handout 8.4)

**Decision: No.** We do not try to disable the back button at all.

**Reason.**
- The back button belongs to the browser. JavaScript cannot reliably control it, and it does nothing against someone who types the URL, opens a new tab, or uses a tool such as curl.

**What actually protects the pages:**
1. **A session check on the server, on every request.** Every protected page calls `require_login()` (or `require_admin()`) before it outputs anything. After log-out the session no longer exists, so the server redirects to the log-in page.
2. **Log-out really destroys the session.** `end_session()` clears `$_SESSION`, deletes the cookie and calls `session_destroy()`.
3. **No-cache headers.** `Cache-Control: no-store` stops the browser from showing a saved copy of the page.
4. **Idle timeout on the server.** After 15 minutes without a request the session ends, even if the browser tab is still open.

## 6. How the verified user reaches Change Password (handout section 10)

**Decision.** A server-side, one-time, expiring **reset authorization** stored in the `password_resets` table.

1. Only after the correct security answer **and** the correct reset OTP, [`verify_otp.php`](../Web/php/pages/verify_otp.php) creates a random 64-character token (`random_bytes(32)`).
2. The database stores only the **SHA-256** of that token, the user it belongs to, `expires_at` (10 minutes) and `used_at`.
3. The token itself is kept in that browser's **server-side** session (`$_SESSION['reset_auth']`). It is never put in the URL, a hidden field or a JavaScript variable.
4. [`change_password.php`](../Web/php/pages/change_password.php) opens only if the session token's hash exists for the same user, is unused and has not expired. Otherwise it redirects to Forgot Password.
5. On success the row is marked `used_at` inside a locked transaction, and the session token is deleted.

**Effect.**
- Typing `/change-password` directly, opening it in another browser, or pressing Reload or Back after success all fail.
- Another user cannot reuse the authorization: it is bound to one account and one session.
- Storing only the hash means a database leak does not reveal a usable token.

## 7. Should the app's database account be allowed to delete log rows? (handout 13.3)

**Decision: No.** The application connects as `boardmap_app`, which is granted only `SELECT, INSERT` on `activity_log` and `security_flags` (see [`database/grants.sql`](../Web/database/grants.sql)). The account has no `DELETE` on any security table; the only tables where it may delete are the two listing tables, so an owner can delete their own boarding house (section 12).

**Reason.**
- The log is the evidence of an attack.
- If an attacker found a flaw (for example SQL injection) and the app account could delete rows, the attacker could erase the evidence. With these grants, MySQL itself refuses `UPDATE` and `DELETE` on the log, even if the PHP code had a bug.
- The tests confirm this: running `UPDATE activity_log` or `DELETE FROM activity_log` as the app account returns "command denied".
- Retention clean-up, if ever needed, would be done by the database administrator with a separate account, not by the website.

## 8. Running the monitoring script automatically (handout section 14)

The script is run by hand during the demo (`php scripts/monitor.php`). To run it every 15 minutes:

**Windows Task Scheduler** (used on this laptop):
```
schtasks /Create /TN "BoardMap Security Monitor" /SC MINUTE /MO 15 ^
  /TR "C:\xampp\php\php.exe C:\Users\MyPc\Documents\BoardMap-Security\Web\scripts\monitor.php" /RU SYSTEM
```

**Linux (cron)**, with a line in `crontab -e`:
```
*/15 * * * * /usr/bin/php /var/www/boardmap-security/scripts/monitor.php >> /var/log/boardmap-monitor.log 2>&1
```

Running it often creates no duplicate flags: the `UNIQUE (pattern, target, flag_day)` key and `INSERT IGNORE` make repeated runs on the same day report "Already flagged today" instead.

## 9. Can a JavaScript file really be hidden? (handout section 15)

**Decision.** No, and we do not rely on hiding it.

**What we did:**
- `.js` and `.css` files are served only through [`router.php`](../Web/public/router.php). When the request is a *document* navigation, meaning someone typed the address into the address bar (`Sec-Fetch-Dest: document`), the router answers "Page Not Found". A normal `<script src>` request sends `Sec-Fetch-Dest: script` and receives the file.
- Directory listing is off, and every `.php` file except the router sits **outside** the web root (`Web/php`, `Web/scripts`, `Web/config.php`). Typing any `.php` name therefore shows "Page Not Found".

**What it protects:** it stops casual viewing, so a visitor typing `/js/register.js` sees nothing.

**What it does not protect:**
- Anyone can still read the JavaScript in the browser's developer tools, or by sending a request with `Sec-Fetch-Dest: script`.
- The browser must download the file to run it, so the file cannot truly be secret.

**Where the real protection is:** on the server. No secret, password rule or security decision depends on JavaScript. Every rule the JavaScript shows is checked again in PHP, and every secret lives in `config.php` outside the web root.

## 10. Hashing vs. encryption (handout section 12, note)

| | Hashing | Encryption |
|---|---|---|
| Reversible? | **No.** A one-way function. | **Yes**, with the key. |
| Used for | Passwords, security answers, OTPs, reset tokens | The **Contact Number** (protection 13) |
| Why | We only ever *compare* these values | The owner must be able to *see* their number again |
| PHP | `password_hash()` / `password_verify()` (OTP: bcrypt; reset token: SHA-256) | `openssl_encrypt()` with `aes-256-gcm` |

**How the Contact Number is encrypted** ([`crypto.php`](../Web/php/crypto.php)):
- AES-256-GCM with a 32-byte key from `config.php`. The key is never in the database or in Git.
- A new random 12-byte IV for every value.
- A 16-byte authentication tag, which detects any change to the stored ciphertext.
- Stored as `base64(IV | tag | ciphertext)`, so the database shows unreadable text.
- It is decrypted only on the owner's own My Profile page.

## 11. Other decisions worth explaining

- **An unregistered username is not counted as a log-in attempt.** The lockout counter is kept per registered username only. Typing a name that does not exist still shows "Invalid username or password.", but it adds nothing to a per-name counter, never locks, and shows no "attempts left" notice. It is still logged as `LOGIN_FAILED` and counts toward the network (IP) limit, so guessing many names from one network is still blocked. Trade-off (accepted): because only real usernames show a counter, the attempts meter can reveal whether a username exists; the IP limit and the rate-limited username check keep bulk harvesting slow. Alert emails go only to real, verified accounts.
- **The counter is consecutive.** It is not reset when a countdown ends. Only a fully successful log-in (password **and** OTP) or a completed password change resets it. So after the 15-second lock, three more failures give 30 seconds, then 60 seconds.
- **The 9th failure and beyond.** Every further 3 failures lock for 60 seconds again. No new alert email is sent, because tier 3 was already reported.
- **Wrong security answers** count toward the same lockout as log-in, as the handout requires.
- **Timing.** For an unknown username we still run `password_verify()` against a dummy Argon2id hash, so a wrong username takes as long as a wrong password.
- **Client IP.** We use `REMOTE_ADDR`. `X-Forwarded-For` is read only when the request comes from a proxy listed in `trusted_proxies` (empty by default). Otherwise an attacker could fake a new IP on every request and avoid IP blocking.
- **Idle timeout vs. dashboard auto-refresh.** The 60-second JSON refresh is not counted as activity, so an unattended dashboard still times out after 15 minutes.
- **What counts as activity.** Real user input on a page (typing, clicking, scrolling, touching) sends a keep-alive request to the server, at most once a minute, so someone filling in a long form is not logged out. The server alone decides: the keep-alive resets the server-side timer, and if the session already expired it answers 401 and the page goes to log-in. While the "Are you still there?" warning is showing, only its button counts.
- **"Attempts left" on the log-in page.** After a failure the page shows how many tries remain before the next lock (for example "2 attempts left before a 15-second lock"). The numbers come from the database, never from the browser, and the per-name count applies to registered usernames only. A made-up username shows only the network limit (see the decision above). The per-name row follows the Username box: the page carries the counts for the names that failed in this browser session (kept server-side in the session, at most 10), and typing a different name hides the row, while typing one of those names again shows its count. The network (IP) limit is enforced but deliberately not counted down on screen, since "N tries left before a block" would only help someone guessing passwords; the page shows a notice only once the network is actually blocked. The page still never says that an alert email was sent (handout 9.2).
- **Header on the Log-in and Register pages.** Handout 3.2 allows only `Home | Register` on Log-in and `Home | Log-in` on Register. To keep the header in the same place on every page, the current page is shown as a highlighted label that is **not a link** ("you are here"), and the links are exactly the ones the handout lists. During a lockout the Register links are disabled (handout 8.3).
- **Username availability check (handout 4.9).** Saying "taken" or "available" necessarily reveals whether a username exists. To stop bulk harvesting, the endpoint is limited per IP to 30 checks per 5 minutes (then HTTP 429). The limit is stored in `Web/storage/ratelimit/`, outside the web root, per IP rather than per session, so clearing cookies does not reset it. The registration form still checks the username on submit.
- **Exact durations.** The OTP expiry, lock end and IP-block end are all computed from a single clock reading, so a 5-minute code is valid for exactly 300 seconds and a 15-second lock lasts exactly 15 seconds. Hashing the OTP takes about half a second, and reading the clock twice could otherwise produce a 299-second code.
- **One source of truth for the limits.** The browser scripts read the username, password and name limits from `data-*` attributes that `settings.php` writes into every page, so a limit is changed in one place only.
- **Name Extension.** The handout's name rules (letters only, not all capitals) would reject `Jr.`, `Sr.`, `II` and `III`. The extension is therefore checked against an allow-list instead: the dropdown values `Jr.` and `Sr.`, and for "Other" exactly `I, II, III, IV, IX, X`. The value is saved exactly as typed and never added to the dropdown.
- **CAPTCHA.** Own image CAPTCHA built with PHP GD (handout option 2). The XAMPP `gd` extension was enabled in `php.ini`. It uses 6 characters, rotated glyphs, noise lines and dots. The answer is kept only in the session, compared case-insensitively, single-use (a new image after every attempt), with a refresh button. Each form has its own CAPTCHA.
- **Honeypot.** A `website` field moved off-screen with CSS, plus `aria-hidden="true"` and `tabindex="-1"`, so neither screen-reader users nor keyboard users reach it. If it contains anything, the server silently redirects back without saving and logs `HONEYPOT_TRIGGERED`.
- **Timestamps** are stored in Philippine time: PHP uses `Asia/Manila` and the MySQL session uses `+08:00`, because the Philippines has no daylight saving time.

## 12. Boarding house listings and approval

- **Three roles, one source of truth.** The role is read from the signed-in user's database row on every request: `role = 'admin'` (set only by `scripts/create_admin.php` or by the database administrator), otherwise the `account_type` chosen at registration (Renter or Boarding House Owner). No form field, cookie or URL can change it. `require_role()` and `require_admin()` refuse the wrong role with 403 and log `ROLE_ACCESS_DENIED` / `ADMIN_ACCESS_DENIED`.
- **Ownership is checked in SQL, not only in the page.** Every owner action loads the row with `WHERE id = ? AND owner_id = <session user>`. Another owner's listing therefore behaves exactly like one that does not exist (Page Not Found), and the attempt is logged as `LISTING_ACCESS_DENIED`. The owner id is never read from the form.
- **Hidden listings answer "Page Not Found".** Pending, rejected and unavailable listings and their photos are visible only to the owner and administrators. Everyone else gets the same 404 as for an unknown id, so ids cannot be probed.
- **Approval states.** New and resubmitted listings are `pending`. An administrator approves (records `approved_by`, `approved_at`) or rejects with a required reason of 10-500 characters (records `reviewed_by`, `reviewed_at`, `rejection_reason`). The UPDATE includes `AND status = 'pending'`, so a listing is decided once even with a double click. Any change to an approved listing other than "Available rooms" sends it back to `pending`, so an owner cannot get a harmless text approved and then change the price or contact number. The owner may hide an approved listing (`unavailable`) and show it again; the owner can never set `approved`.
- **Photo uploads.** At most 6 photos of at most 5 MB each. The type is decided from the file content (`finfo` and `getimagesize` must agree on JPEG, PNG or WebP), never from the name or the browser's Content-Type. Dimensions are limited to 6000 px to prevent decompression bombs. Every image is decoded and re-encoded by GD into a new JPEG, which drops metadata and any code hidden in the file (a JPEG with PHP appended is stored without it). Files get a random 32-hex-character name, live in `storage/uploads/listings` outside the web root, and are served only by `/photo`, which applies the same visibility rule as the details page and sends `image/jpeg` with `nosniff`. The tests use a separate folder (`storage/uploads-test`) so a test run can never touch real photos.
- **Database rights.** The app account may DELETE only in the two listing tables, because owners may delete their own listings; it still cannot UPDATE or DELETE the activity log.
- **User Accounts page is view only.** Administrators can search accounts but cannot edit or delete them from the web, so a stolen admin session cannot be used to remove accounts or change roles. Password hashes, answers and the encrypted contact number are never selected on that page.

