<?php
declare(strict_types=1);

/*
 * GET /admin/api/dashboard - JSON for the dashboard's 60-second auto-refresh.
 * require_admin(true): logged out -> 401 with an EMPTY body; normal user ->
 * 403 empty (and ADMIN_ACCESS_DENIED logged). No log data leaves the server
 * without an admin session. This request does not reset the idle timer.
 * Values are sent as plain JSON text; js/dashboard.js inserts them with
 * textContent, never innerHTML, so attacker-typed usernames cannot run.
 */
require APP_ROOT . '/php/dashboard_data.php';
send_no_cache_headers();
require_admin(true);
json_out(dashboard_data(dashboard_filters($_GET)));
