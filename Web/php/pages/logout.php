<?php
declare(strict_types=1);

/*
 * Log-out (POST only, CSRF-checked by the router).
 * The whole session is destroyed and the cookie deleted. Protected pages
 * also send no-store headers, so Back cannot show them from the cache.
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/');
}
$user = current_user(false);
if ($user) {
    log_event('LOGOUT', $user['username'], $user['id_number'], 'User logged out');
}
end_session();
flash('success', 'You have been logged out.');
redirect('/login');
