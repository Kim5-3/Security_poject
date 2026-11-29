# BoardMap Security — Error Message Mapping (P6)

Every validation rule, core and system, with its exact message.

- **Server:** the rules live in [`Web/php/validation.php`](../Web/php/validation.php) and are always applied.
- **Browser:** [`Web/public/js/register.js`](../Web/public/js/register.js) repeats them for instant feedback.
- **Display:** each message appears directly under its own field.
- **`<Label>`** below is replaced by the field's name: First Name, Middle Name or Family Name; Barangay, Municipality / City, Province or Country.

## Core fields

| Field | Rule | Exact message |
|---|---|---|
| ID Number | Required | ID Number is required. |
| ID Number | Format `xxxx-xxxx` (4 digits, hyphen, 4 digits) | ID Number must follow the format xxxx-xxxx. |
| ID Number | Unique (primary key) | This ID Number is already registered. |
| First / Family Name | Required | `<Label>` is required. |
| First / Middle / Family Name | No digits (also "4nn") | Numbers are not allowed in `<Label>`. |
| First / Middle / Family Name | No special characters | Special characters are not allowed in `<Label>`. |
| First / Middle / Family Name | No double spaces | Double space is not allowed. |
| First / Middle / Family Name | 2–50 characters | `<Label>` must be 2 to 50 characters. |
| First / Middle / Family Name | Not all capital letters | Do not use all capital letters. |
| First / Middle / Family Name | No 3 identical letters in a row (any case) | Three consecutive identical letters are not allowed. |
| First / Middle / Family Name | First letter of each word capital | First letter of your name must be capital. |
| First / Middle / Family Name | Rest of each word lower case | Only the first letter of each word may be capital. |
| Middle Name | Optional; if filled, all rules above apply | (same messages) |
| Name Extension | Dropdown value must be Jr., Sr. or Other | Please select a valid name extension. |
| Name Extension (Other) | Required when "Other" is chosen | Please type your name extension. |
| Name Extension (Other) | One of I, II, III, IV, IX, X | Name extension must be one of: I, II, III, IV, IX, X. |
| Birthdate | Required | Birthdate is required. |
| Birthdate | Real date; age 120 or less | Please enter a valid birthdate. |
| Birthdate | Not in the future | Birthdate cannot be in the future. |
| Birthdate | Age 18 or more (calculated by the server) | You must be at least 18 years old to register. |
| Purok / Street | Required | Purok / Street is required. |
| Purok / Street | Letters, digits, spaces | Purok / Street may contain letters, digits and spaces only. |
| Purok / Street | No double spaces | Double space is not allowed. |
| Purok / Street | 3–50 characters | Purok / Street must be 3 to 50 characters. |
| Barangay / City / Province / Country | Required | `<Label>` is required. |
| Barangay / City / Province / Country | Letters and spaces | `<Label>` may contain letters and spaces only. |
| Barangay / City / Province / Country | No double spaces | Double space is not allowed. |
| Barangay / City / Province / Country | 2–50 characters | `<Label>` must be 2 to 50 characters. |
| Barangay / City / Province / Country | Title Case | `<Label>` must be in Title Case (for example: Agusan Del Norte). |
| ZIP Code | Required | ZIP Code is required. |
| ZIP Code | Exactly 4 digits | ZIP Code must be exactly 4 digits. |
| Email | Required | Email is required. |
| Email | No spaces | Email must not contain spaces. |
| Email | At most 100 characters | Email must be at most 100 characters. |
| Email | Valid format | Please enter a valid email address. |
| Email | Unique (stored lower-case) | This email is already registered. |
| Username | Required | Username is required. |
| Username | Letters and digits only | Username may contain letters and digits only. |
| Username | Starts with a letter | Username must start with a letter. |
| Username | 6–20 characters | Username must be 6 to 20 characters. |
| Username | Unique (case-insensitive) | This username is already taken. |
| Password | Required | Password is required. |
| Password | At least 8 characters | Password must be at least 8 characters. |
| Password | At most 64 characters | Password must be at most 64 characters. |
| Password | Not Weak | Password is too weak. Use at least 3 of: upper case, lower case, number, symbol - and avoid your username. |
| Re-enter Password | Required | Please re-enter your password. |
| Re-enter Password | Must match | Passwords do not match. |
| Question 1–3 | Required | Please choose a question. |
| Question 1–3 | From the Section 5 bank (Q1–Q8) | Please choose a question from the list. |
| Question 1–3 | Three different questions | Choose three different questions. |
| Answer 1–3 | Required | Answer is required. |
| Answer 1–3 | Letters and spaces only | Answer may contain letters and spaces only. |
| Answer 1–3 | No double spaces | Double space is not allowed. |
| Answer 1–3 | 2–50 characters | Answer must be 2 to 50 characters. |
| Privacy consent | Box must be ticked | You must agree to the Privacy Notice to register. |
| CAPTCHA | Correct answer (all three forms) | The CAPTCHA answer is incorrect. Please try again with the new image. |

## System fields (BoardMap)

| Field | Kind | Required? | Rule | Exact message |
|---|---|---|---|---|
| Contact Number | Formatted number, **encrypted** | Required | 11 digits, starts with 09 | Contact Number is required. / Contact number must be 11 digits and start with 09. |
| Account Type | Dropdown | Required | Renter or Boarding House Owner; any other value is rejected by the server | Please select a valid account type. |
| Valid ID Expiration Date | Date | Required | empty | Valid ID Expiration Date is required. |
| | | | not a real date (e.g. 2030-02-31) | Please enter a valid date for the Valid ID Expiration Date. |
| | | | before today (expired) | Your valid ID is already expired. Please use an ID that has not expired. |
| | | | more than 15 years from today | Valid ID Expiration Date cannot be more than 15 years from today. |
| School / Workplace / Business | Free text | Required | empty | School / Workplace / Business is required. |
| | | | shorter than 2 or longer than 100 characters | School / Workplace / Business must be 2 to 100 characters. |
| | | | other characters, or no letter at all | School / Workplace / Business may only use letters, numbers, spaces and . , ' & ( ) / - |

## Log-in, OTP and recovery messages

| Situation | Exact message |
|---|---|
| Wrong username **or** wrong password | Invalid username or password. |
| Account locked (countdown shown) | Too many failed attempts. Try again in N seconds. |
| IP blocked | Too many failed attempts from your network. Please wait for the countdown to finish. |
| After 2 consecutive failures | Forgot Password? Reset Here (link) |
| Wrong OTP | Incorrect code. You have N attempts left. |
| 3 wrong OTPs | Too many wrong codes. This code is cancelled - please request a new code. |
| Expired OTP | This code has expired. Please request a new code. |
| Used or cancelled OTP | This code is no longer valid. Please request a new code. |
| Resend within 60 s | Please wait N seconds before requesting a new code. |
| More than 3 resends in 15 min | You have requested too many codes. Please try again in 15 minutes. |
| Forgot Password: question not one of the account's | Please choose one of the questions shown. |
| Forgot Password: answers differ | Answers do not match. |
| Forgot Password: wrong answer (real or unknown user) | The answer is incorrect. |
| Change Password: mismatch | Mismatch Password. |
| Change Password: one of the last 3 passwords | You cannot reuse a recent password. |
| Change Password: success | Successfully Change Password. (shown as a notice that fades out after 5 seconds or closes with ×) |
| Change Password opened without verification | No message: the page does not open and the browser is sent to Forgot Password. |
| Normal user opens the dashboard | Access denied. This page is only for administrators. |
| Idle timeout | No message after the fact: the 1-minute warning below is the notice, then the browser is sent to Log-in. |
| Idle warning (1 minute before) | Are you still there? For your security you will be logged out in N seconds. |
| Log-in after a failure (not locked) | N attempts left before a 15/30/60-second lock. |
| Log-in, failures from this network | Network limit: N of 10 attempts left before a 10-minute block. |
| Log-in while the account is locked | Log-in temporarily locked. Too many failed attempts (N in a row). Try again in m:ss. |
| Log-in while the IP is blocked | Your network is temporarily blocked. Too many failed attempts from your network (10 in 10 minutes). Try again in m:ss. |
| Countdown finished | You can try again now. N attempts left before a N-second lock. |
| Username check used too often (more than 30 in 5 minutes from one IP) | Too many checks. Please wait N seconds; the form will still check your username when you submit. |
| Missing or invalid CSRF token | Your security token was missing or expired. Please go back, reload the page and try again. |

## Boarding house listing form (owners)

| Field | Rule | Exact message |
|---|---|---|
| Boarding House Name | required | Boarding house name is required. |
| | 3-80 characters | Boarding house name must be 3 to 80 characters. |
| | letters, numbers, spaces and . , ' & ( ) # - | Boarding house name may only use letters, numbers, spaces and . , ' & ( ) # - |
| Complete Address | required | Complete address is required. |
| | 10-200 characters | Complete address must be 10 to 200 characters (street, barangay, city). |
| | letters, numbers, spaces and . , ' # / ( ) - | Complete address may only use letters, numbers, spaces and . , ' # / ( ) - |
| Monthly Rental Price | required | Monthly rental price is required. |
| | whole number 500-50,000 | Monthly rental price must be a whole number from 500 to 50,000 pesos. |
| Short Description | required | Short description is required. |
| | 20-500 characters | Short description must be 20 to 500 characters. |
| Number of Rooms | required | Number of rooms is required. |
| | whole number 1-200 | Number of rooms must be a whole number from 1 to 200. |
| Available Rooms | required | Available rooms is required (enter 0 if full). |
| | whole number | Available rooms must be a whole number. |
| | not more than Number of Rooms | Available rooms cannot be more than the number of rooms. |
| Amenities | at least one | Choose at least one amenity. |
| | only from the list | Please choose amenities from the list only. |
| House Rules | required | House rules are required. |
| | 10-1000 characters | House rules must be 10 to 1000 characters. |
| Contact Number | required | Contact number is required. |
| | 11 digits starting with 09 | Contact number must be 11 digits and start with 09. |
| Contact Email (optional) | valid email or empty | Contact email must be a valid email address (for example name@example.com), or leave it empty. |
| Photos | at least one in total | Add at least one photo of the boarding house. |
| | at most 6 | A boarding house can have at most 6 photos. Remove some first. |
| | at most 5 MB each | Photo "name" is larger than 5 MB. |
| | JPG, PNG or WebP (checked by content) | Photo "name" is not a JPG, PNG or WebP image. |
| | 200x150 to 6000x6000 pixels | Photo "name" must be between 200 x 150 and 6000 x 6000 pixels. |
| | decodable | Photo "name" is damaged and could not be read. |

## Listing approval (administrators)

| Situation | Exact message |
|---|---|
| Reject without a reason | A reason for rejection is required. |
| Reason shorter than 10 or longer than 500 characters | The reason for rejection must be 10 to 500 characters. |
| Listing already decided | "Name" is no longer waiting for review. |
| Wrong role opens a page | Access denied. This page is not available for your account type. |
| Listing that does not exist or may not be seen | Page Not Found (same as any unknown page) |
