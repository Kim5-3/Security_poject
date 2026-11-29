<?php
declare(strict_types=1);

/*
 * validation.php - every registration rule and its EXACT error message.
 *
 * The browser (js/register.js) runs the same rules for instant feedback,
 * but THIS file is the real check: it runs on every submit, so turning
 * JavaScript off or editing the form with browser tools changes nothing
 * (handout S3). docs/ERROR_MESSAGE_MAPPING.md lists every rule below.
 */

const NAME_EXTENSION_OPTIONS = ['Jr.', 'Sr.'];                     // the dropdown list
const NAME_EXTENSION_OTHER = ['I', 'II', 'III', 'IV', 'IX', 'X'];  // allowed when "Other" is picked (handout 4.5)

// ---- System fields (BoardMap-specific, handout 4.2) ----
const ACCOUNT_TYPES = ['Renter', 'Boarding House Owner'];
const ID_EXPIRY_MAX_YEARS = 15;   // Valid ID Expiration Date may be at most this far ahead
const AFFILIATION_MAX = 100;      // School / Workplace / Business length
const COUNTRY_OPTIONS = ['Philippines', 'United States', 'Canada', 'United Kingdom', 'Australia', 'Japan', 'South Korea', 'Singapore', 'Malaysia', 'Thailand', 'Vietnam', 'Indonesia', 'United Arab Emirates', 'Saudi Arabia', 'Qatar', 'Hong Kong'];

/**
 * Name rules (handout 4.5) for First / Middle / Family Name.
 * Returns the error message, or null when the name is valid.
 * Checks run in a fixed order so the message names the FIRST mistake.
 */
function validate_name(string $value, string $label, bool $required): ?string
{
    if ($value === '') {
        return $required ? "$label is required." : null;
    }
    if (preg_match('/\d/u', $value)) {
        return "Numbers are not allowed in $label.";               // also catches "4nn"
    }
    if (preg_match('/[^\p{L} ]/u', $value)) {
        return "Special characters are not allowed in $label.";
    }
    if (str_contains($value, '  ')) {
        return 'Double space is not allowed.';
    }
    $length = mb_strlen($value);
    if ($length < NAME_MIN || $length > NAME_MAX) {
        return "$label must be " . NAME_MIN . ' to ' . NAME_MAX . ' characters.';
    }
    $letters = preg_replace('/\s/u', '', $value);
    if (mb_strlen($letters) > 1 && $letters === mb_strtoupper($letters) && $letters !== mb_strtolower($letters)) {
        return 'Do not use all capital letters.';
    }
    if (preg_match('/(\p{L})\1\1/iu', $value)) {
        return 'Three consecutive identical letters are not allowed.'; // Juaaan and JuAaan
    }
    foreach (explode(' ', $value) as $word) {
        $first = mb_substr($word, 0, 1);
        $rest = mb_substr($word, 1);
        if ($first !== mb_strtoupper($first)) {
            return 'First letter of your name must be capital.';
        }
        if ($rest !== mb_strtolower($rest)) {
            return 'Only the first letter of each word may be capital.';
        }
    }
    return null;
}

/** Barangay / City / Province / Country: letters and spaces, Title Case. */
function validate_place(string $value, string $label, int $min = 2, int $max = 50): ?string
{
    if ($value === '') {
        return "$label is required.";
    }
    if (!preg_match('/^[\p{L} ]+$/u', $value)) {
        return "$label may contain letters and spaces only.";
    }
    if (str_contains($value, '  ')) {
        return 'Double space is not allowed.';
    }
    $length = mb_strlen($value);
    if ($length < $min || $length > $max) {
        return "$label must be $min to $max characters.";
    }
    foreach (explode(' ', $value) as $word) {
        if (mb_substr($word, 0, 1) !== mb_strtoupper(mb_substr($word, 0, 1)) || mb_substr($word, 1) !== mb_strtolower(mb_substr($word, 1))) {
            return "$label must be in Title Case (for example: Agusan Del Norte).";
        }
    }
    return null;
}

/** Calculates age on the server - the Age sent by the browser is ignored. */
function age_from_birthdate(DateTimeImmutable $birthdate, ?DateTimeImmutable $today = null): int
{
    $today ??= new DateTimeImmutable('today');
    return $birthdate->diff($today)->y;
}

/**
 * Password strength (Weak / Medium / Strong). Same rules as js/password-meter.js.
 *  - Weak:   fewer than 8 characters, OR fewer than 3 character types,
 *            OR contains the username or a very common word.
 *  - Medium: at least 8 characters and 3 of the 4 types
 *            (lower case, upper case, digit, symbol).
 *  - Strong: at least 12 characters and all 4 types.
 * Weak passwords are refused.
 */
function password_strength(string $password, string $username = ''): string
{
    $length = mb_strlen($password);
    $types = (int)preg_match('/[a-z]/', $password) + (int)preg_match('/[A-Z]/', $password)
           + (int)preg_match('/\d/', $password) + (int)preg_match('/[^A-Za-z0-9]/', $password);
    $lower = mb_strtolower($password);
    foreach (['password', 'qwerty', '12345', 'boardmap', 'admin', 'letmein'] as $common) {
        if (str_contains($lower, $common)) {
            return 'Weak';
        }
    }
    if ($username !== '' && mb_strlen($username) >= 3 && str_contains($lower, mb_strtolower($username))) {
        return 'Weak';
    }
    if ($length < PASSWORD_MIN || $types < 3) {
        return 'Weak';
    }
    return ($length >= 12 && $types === 4) ? 'Strong' : 'Medium';
}

/** Shared by Registration and Change Password. Returns null when acceptable. */
function validate_new_password(string $password, string $username = ''): ?string
{
    if ($password === '') {
        return 'Password is required.';
    }
    $length = mb_strlen($password);
    if ($length < PASSWORD_MIN) {
        return 'Password must be at least ' . PASSWORD_MIN . ' characters.';
    }
    if ($length > PASSWORD_MAX) {
        return 'Password must be at most ' . PASSWORD_MAX . ' characters.';
    }
    if (password_strength($password, $username) === 'Weak') {
        return 'Password is too weak. Use at least 3 of: upper case, lower case, number, symbol - and avoid your username.';
    }
    return null;
}

function validate_username_format(string $username): ?string
{
    if ($username === '') {
        return 'Username is required.';
    }
    if (!preg_match('/^[A-Za-z0-9]+$/', $username)) {
        return 'Username may contain letters and digits only.';
    }
    if (!preg_match('/^[A-Za-z]/', $username)) {
        return 'Username must start with a letter.';
    }
    $length = strlen($username);
    if ($length < USERNAME_MIN || $length > USERNAME_MAX) {
        return 'Username must be ' . USERNAME_MIN . ' to ' . USERNAME_MAX . ' characters.';
    }
    return null;
}

/** Security answer: 2-50 characters, letters and spaces only, no double spaces (handout 5). */
function validate_answer(string $answer): ?string
{
    if ($answer === '') {
        return 'Answer is required.';
    }
    if (!preg_match('/^[\p{L} ]+$/u', $answer)) {
        return 'Answer may contain letters and spaces only.';
    }
    if (str_contains($answer, '  ')) {
        return 'Double space is not allowed.';
    }
    $length = mb_strlen($answer);
    if ($length < 2 || $length > 50) {
        return 'Answer must be 2 to 50 characters.';
    }
    return null;
}

/**
 * Validates the whole registration form.
 * Returns [clean values, errors keyed by field name].
 * Uniqueness (ID / email / username) is checked here too, with prepared statements.
 */
function validate_registration(array $in): array
{
    $v = static fn(string $k): string => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
    $errors = [];
    $clean = [];

    // ID Number (4.4)
    $clean['id_number'] = $v('id_number');
    if ($clean['id_number'] === '') {
        $errors['id_number'] = 'ID Number is required.';
    } elseif (!preg_match('/^\d{4}-\d{4}$/', $clean['id_number'])) {
        $errors['id_number'] = 'ID Number must follow the format xxxx-xxxx.';
    }

    // Names (4.5)
    foreach (['first_name' => ['First Name', true], 'middle_name' => ['Middle Name', false], 'family_name' => ['Family Name', true]] as $field => [$label, $required]) {
        $clean[$field] = $v($field);
        if ($msg = validate_name($clean[$field], $label, $required)) {
            $errors[$field] = $msg;
        }
    }

    // Name Extension: Jr., Sr. or Other (I, II, III, IV, IX, X) - saved exactly as typed
    $ext = $v('name_extension');
    $clean['name_extension'] = null;
    if ($ext === 'Other') {
        $other = $v('name_extension_other');
        if ($other === '') {
            $errors['name_extension_other'] = 'Please type your name extension.';
        } elseif (!in_array($other, NAME_EXTENSION_OTHER, true)) {
            $errors['name_extension_other'] = 'Name extension must be one of: ' . implode(', ', NAME_EXTENSION_OTHER) . '.';
        } else {
            $clean['name_extension'] = $other;
        }
    } elseif ($ext !== '') {
        if (in_array($ext, NAME_EXTENSION_OPTIONS, true)) {
            $clean['name_extension'] = $ext;
        } else {
            $errors['name_extension'] = 'Please select a valid name extension.'; // dropdown values can be faked
        }
    }

    // Birthdate and Age (4.6) - age is ALWAYS recalculated here
    $birth = $v('birthdate');
    $birthDate = DateTimeImmutable::createFromFormat('!Y-m-d', $birth);
    if ($birth === '') {
        $errors['birthdate'] = 'Birthdate is required.';
    } elseif (!$birthDate || $birthDate->format('Y-m-d') !== $birth) {
        $errors['birthdate'] = 'Please enter a valid birthdate.';
    } elseif ($birthDate > new DateTimeImmutable('today')) {
        $errors['birthdate'] = 'Birthdate cannot be in the future.';
    } elseif (age_from_birthdate($birthDate) > 120) {
        $errors['birthdate'] = 'Please enter a valid birthdate.';
    } elseif (age_from_birthdate($birthDate) < 18) {
        $errors['birthdate'] = 'You must be at least 18 years old to register.';
    } else {
        $clean['birthdate'] = $birth;
        $clean['age'] = age_from_birthdate($birthDate);
    }

    // Address (4.7)
    $clean['street'] = $v('street');
    if ($clean['street'] === '') {
        $errors['street'] = 'Purok / Street is required.';
    } elseif (!preg_match('/^[\p{L}0-9 ]+$/u', $clean['street'])) {
        $errors['street'] = 'Purok / Street may contain letters, digits and spaces only.';
    } elseif (str_contains($clean['street'], '  ')) {
        $errors['street'] = 'Double space is not allowed.';
    } elseif (mb_strlen($clean['street']) < 3 || mb_strlen($clean['street']) > 50) {
        $errors['street'] = 'Purok / Street must be 3 to 50 characters.';
    }
    foreach (['barangay' => 'Barangay', 'city' => 'Municipality / City', 'province' => 'Province', 'country' => 'Country'] as $field => $label) {
        $clean[$field] = $v($field);
        if ($msg = validate_place($clean[$field], $label)) {
            $errors[$field] = $msg;
        }
    }
    // The form offers a fixed list, so a value outside it never came from the page.
    if (!isset($errors['country']) && !in_array($clean['country'], COUNTRY_OPTIONS, true)) {
        $errors['country'] = 'Please choose a country from the list.';
    }
    $clean['zip_code'] = $v('zip_code');
    if ($clean['zip_code'] === '') {
        $errors['zip_code'] = 'ZIP Code is required.';
    } elseif (!preg_match('/^\d{4}$/', $clean['zip_code'])) {
        $errors['zip_code'] = 'ZIP Code must be exactly 4 digits.';
    }

    // Email (4.8) - stored in lower case
    $rawEmail = is_string($in['email'] ?? null) ? $in['email'] : '';
    $clean['email'] = mb_strtolower(trim($rawEmail));
    if ($clean['email'] === '') {
        $errors['email'] = 'Email is required.';
    } elseif (preg_match('/\s/', trim($rawEmail))) {
        $errors['email'] = 'Email must not contain spaces.';
    } elseif (mb_strlen($clean['email']) > 100) {
        $errors['email'] = 'Email must be at most 100 characters.';
    } elseif (!filter_var($clean['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    // Username and Password (4.9)
    $clean['username'] = $v('username');
    if ($msg = validate_username_format($clean['username'])) {
        $errors['username'] = $msg;
    }
    $password = is_string($in['password'] ?? null) ? $in['password'] : '';
    $confirm = is_string($in['password_confirm'] ?? null) ? $in['password_confirm'] : '';
    if ($msg = validate_new_password($password, $clean['username'])) {
        $errors['password'] = $msg;
    }
    if ($confirm === '') {
        $errors['password_confirm'] = 'Please re-enter your password.';
    } elseif (!isset($errors['password']) && !hash_equals($password, $confirm)) {
        $errors['password_confirm'] = 'Passwords do not match.';
    }
    $clean['password'] = $password;

    // Authentication questions (section 5) - three DIFFERENT questions from the bank
    $clean['answers'] = [];
    $chosen = [];
    for ($i = 1; $i <= AUTH_QUESTION_COUNT; $i++) {
        $q = $v("question_$i");
        $a = $v("answer_$i");
        if ($q === '') {
            $errors["question_$i"] = 'Please choose a question.';
        } elseif (!ctype_digit($q) || !isset(QUESTION_BANK[(int)$q])) {
            $errors["question_$i"] = 'Please choose a question from the list.';
        } elseif (in_array((int)$q, $chosen, true)) {
            $errors["question_$i"] = 'Choose three different questions.';
        } else {
            $chosen[] = (int)$q;
        }
        if ($msg = validate_answer($a)) {
            $errors["answer_$i"] = $msg;
        }
        $clean['answers'][$i] = ['question' => (int)$q, 'answer' => $a];
    }

    // System fields (4.2)
    $clean['contact_number'] = $v('contact_number');
    if ($clean['contact_number'] === '') {
        $errors['contact_number'] = 'Contact Number is required.';
    } elseif (!preg_match('/^09\d{9}$/', $clean['contact_number'])) {
        $errors['contact_number'] = 'Contact number must be 11 digits and start with 09.';
    }
    $clean['account_type'] = $v('account_type');
    if (!in_array($clean['account_type'], ACCOUNT_TYPES, true)) {
        $errors['account_type'] = 'Please select a valid account type.';
    }
    // Valid ID Expiration Date (date): a real date, not expired, at most ID_EXPIRY_MAX_YEARS ahead.
    $clean['id_expiry_date'] = $v('id_expiry_date');
    $exp = DateTimeImmutable::createFromFormat('!Y-m-d', $clean['id_expiry_date']);
    $today = new DateTimeImmutable('today');
    if ($clean['id_expiry_date'] === '') {
        $errors['id_expiry_date'] = 'Valid ID Expiration Date is required.';
    } elseif (!$exp || $exp->format('Y-m-d') !== $clean['id_expiry_date']) {
        $errors['id_expiry_date'] = 'Please enter a valid date for the Valid ID Expiration Date.';
    } elseif ($exp < $today) {
        $errors['id_expiry_date'] = 'Your valid ID is already expired. Please use an ID that has not expired.';
    } elseif ($exp > $today->modify('+' . ID_EXPIRY_MAX_YEARS . ' years')) {
        $errors['id_expiry_date'] = 'Valid ID Expiration Date cannot be more than ' . ID_EXPIRY_MAX_YEARS . ' years from today.';
    }
    // School / Workplace / Business (free text)
    $clean['affiliation'] = preg_replace('/\s+/', ' ', $v('affiliation'));
    if ($clean['affiliation'] === '') {
        $errors['affiliation'] = 'School / Workplace / Business is required.';
    } elseif (mb_strlen($clean['affiliation']) < 2 || mb_strlen($clean['affiliation']) > AFFILIATION_MAX) {
        $errors['affiliation'] = 'School / Workplace / Business must be 2 to ' . AFFILIATION_MAX . ' characters.';
    } elseif (!preg_match("/^[\\p{L}\\p{N} .,'&()\\/-]+$/u", $clean['affiliation']) || !preg_match('/\\p{L}/u', $clean['affiliation'])) {
        $errors['affiliation'] = 'School / Workplace / Business may only use letters, numbers, spaces and . , \' & ( ) / -';
    }
    // Privacy consent (4.3)
    if (($in['privacy_consent'] ?? '') !== '1') {
        $errors['privacy_consent'] = 'You must agree to the Privacy Notice to register.';
    }

    // Uniqueness (prepared statements). Only checked when the format is valid.
    if (!isset($errors['id_number']) && record_exists('SELECT 1 FROM users WHERE id_number = ?', [$clean['id_number']])) {
        $errors['id_number'] = 'This ID Number is already registered.';
    }
    if (!isset($errors['email']) && record_exists('SELECT 1 FROM users WHERE email = ?', [$clean['email']])) {
        $errors['email'] = 'This email is already registered.';
    }
    if (!isset($errors['username']) && record_exists('SELECT 1 FROM users WHERE username = ?', [$clean['username']])) {
        $errors['username'] = 'This username is already taken.';
    }

    return [$clean, $errors];
}

function record_exists(string $sql, array $params): bool
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (bool)$stmt->fetchColumn();
}
