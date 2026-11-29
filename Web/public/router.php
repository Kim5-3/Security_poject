<?php
declare(strict_types=1);

/*
 * public/router.php - the ONLY PHP file inside the web root.
 * Every request comes here (PHP built-in server router, or .htaccess on
 * Apache). It:
 *   1. serves files from css/, js/ and images/ (with security headers),
 *   2. checks the CSRF token of EVERY POST request in one place,
 *   3. sends the request to the right page in ../php/pages/.
 * Anything else - including typing a .php file name, a folder, or
 * scripts/monitor.php - shows "Page Not Found".
 */

require dirname(__DIR__) . '/php/bootstrap.php';

send_security_headers();
$path = request_path();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// ---- 1. Static files ----------------------------------------------------
if (preg_match('~^/(css|js|images)/([A-Za-z0-9._/-]+)$~', $path, $m) && !str_contains($path, '..')) {
    $file = __DIR__ . '/' . $m[1] . '/' . $m[2];
    $types = ['css' => 'text/css', 'js' => 'text/javascript', 'png' => 'image/png', 'svg' => 'image/svg+xml', 'jpg' => 'image/jpeg', 'ico' => 'image/x-icon', 'webp' => 'image/webp'];
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    // A .js or .css typed straight into the address bar is a "document"
    // request; real <script>/<link> loads are not. We answer the typed one
    // with "Page Not Found". (This only hides the file from casual
    // viewing - see docs/DESIGN_DECISIONS.md: JavaScript cannot truly be hidden.)
    $dest = $_SERVER['HTTP_SEC_FETCH_DEST'] ?? '';
    if (is_file($file) && isset($types[$ext]) && !(in_array($ext, ['js', 'css'], true) && $dest === 'document')) {
        header('Content-Type: ' . $types[$ext] . (in_array($ext, ['css', 'js', 'svg'], true) ? '; charset=utf-8' : ''));
        header('Cache-Control: public, max-age=300');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }
    start_secure_session();
    render_error_page(404, 'Page Not Found', 'The page you are looking for does not exist.');
    exit;
}

// ---- 2. Session + CSRF --------------------------------------------------
start_secure_session();
if ($method === 'POST') {
    verify_csrf_or_fail();   // protection 3: every POST, before any page code
}

// ---- 3. Routes -----------------------------------------------------------
$routes = [
    '/'                       => 'home.php',
    '/register'               => 'register.php',
    '/login'                  => 'login.php',
    '/verify-otp'             => 'verify_otp.php',
    '/forgot-password'        => 'forgot_password.php',
    '/change-password'        => 'change_password.php',
    '/privacy'                => 'privacy.php',
    '/account'                => 'account.php',
    '/logout'                 => 'logout.php',
    '/profile'                => 'profile.php',
    '/listings'               => 'listings_browse.php',
    '/listings/view'          => 'listing_view.php',
    '/photo'                  => 'photo.php',
    '/owner/listings'         => 'owner_listings.php',
    '/owner/listings/new'     => 'owner_listing_form.php',
    '/owner/listings/edit'    => 'owner_listing_form.php',
    '/owner/listings/delete'  => 'owner_listing_actions.php',
    '/owner/listings/availability' => 'owner_listing_actions.php',
    '/admin'                  => 'admin_home.php',
    '/admin/approvals'        => 'admin_approvals.php',
    '/admin/listings'         => 'admin_listings.php',
    '/admin/listings/decision' => 'admin_decision.php',
    '/admin/users'            => 'admin_users.php',
    '/admin/dashboard'        => 'admin_dashboard.php',
    '/admin/api/dashboard'    => 'admin_api.php',
    '/captcha'                => 'captcha.php',
    '/api/username-available' => 'username_available.php',
    '/session/keepalive'      => 'keepalive.php',
];

if (isset($routes[$path])) {
    require dirname(__DIR__) . '/php/pages/' . $routes[$path];
    exit;
}

render_error_page(404, 'Page Not Found', 'The page you are looking for does not exist.');
