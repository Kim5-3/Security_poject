<?php
declare(strict_types=1);

/*
 * GET /api/username-available?username=... - used by js/register.js to say
 * "available" or "taken" while the user types (handout 4.9).
 * It is only a convenience: the server checks again when the form is sent.
 * Rate-limited per IP (USERNAME_CHECK_LIMIT per window) against username harvesting.
 */
$wait = rate_limit('username_check', USERNAME_CHECK_LIMIT, USERNAME_CHECK_WINDOW_SECONDS);
if ($wait > 0) {
    header('Retry-After: ' . $wait);
    json_out(['available' => false, 'message' => "Too many checks. Please wait $wait seconds; the form will still check your username when you submit."], 429);
}
$username = trim((string)($_GET['username'] ?? ''));
$formatError = validate_username_format($username);
if ($formatError) {
    json_out(['available' => false, 'message' => $formatError]);
}
$taken = record_exists('SELECT 1 FROM users WHERE username = ?', [$username]);
json_out(['available' => !$taken, 'message' => $taken ? 'This username is already taken.' : 'Username is available.']);
