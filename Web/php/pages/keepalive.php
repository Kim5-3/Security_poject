<?php
declare(strict_types=1);

/*
 * POST /session/keepalive - the "Stay logged in" button of the idle warning.
 * It is a normal authenticated request, so it resets the idle timer. If the
 * session already expired on the server, it answers 401 and the page
 * redirects to log-in.
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false], 405);
}
$user = current_user();
json_out(['ok' => (bool)$user], $user ? 200 : 401);
