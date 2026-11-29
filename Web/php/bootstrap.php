<?php
declare(strict_types=1);

/*
 * bootstrap.php - loaded first by every request (public/index.php) and by
 * the command-line scripts. It sets up, in this order:
 *   1. configuration (secrets live in Web/config.php, outside the web root)
 *   2. timezone and error handling (protection 10)
 *   3. the database connection (PDO, prepared statements only)
 *   4. every helper module
 */

define('APP_ROOT', dirname(__DIR__));           // .../Web
define('STORAGE_DIR', APP_ROOT . '/storage');   // logs, mail outbox, backups (not web-reachable)

require APP_ROOT . '/php/settings.php';

// ---- 1. Configuration --------------------------------------------------
// BMS_ENV=test (set only by the automated test runner) selects a separate
// test database and the file mail transport. Normal runs use config.php.
$configFile = getenv('BMS_ENV') === 'test' ? APP_ROOT . '/config.test.php' : APP_ROOT . '/config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    exit('Setup incomplete: copy config.sample.php to config.php and fill in the values.');
}
$GLOBALS['config'] = require $configFile;

function config(string $key, mixed $default = null): mixed
{
    return $GLOBALS['config'][$key] ?? $default;
}

// ---- 2. Timezone and error handling (protection 10) --------------------
date_default_timezone_set(APP_TIMEZONE);

error_reporting(E_ALL);
ini_set('display_errors', config('app_env') === 'development' ? '1' : '0'); // never show errors in production
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_DIR . '/logs/php_errors.log');                  // outside the web root

// Turn PHP warnings into exceptions so they are handled in one place.
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// Any uncaught error: write the real details to the private log, show the
// user a calm generic page. SQL errors and file paths never reach the browser.
set_exception_handler(static function (Throwable $e): void {
    error_log(sprintf('[%s] %s: %s in %s:%d', date('c'), get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "An internal error occurred. See storage/logs/php_errors.log\n");
        exit(1);
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (function_exists('render_error_page')) {
        render_error_page(500, 'Something went wrong', 'We could not complete your request. Please try again in a moment.');
    } else {
        echo 'We could not complete your request. Please try again in a moment.';
    }
    exit;
});

// ---- 3. Database -------------------------------------------------------
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(config('db_dsn'), config('db_user'), config('db_password'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errors become exceptions (logged, never shown)
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,                  // real server-side prepared statements
        ]);
        $pdo->exec("SET time_zone = '+08:00'");                     // NOW() is Philippine time
    }
    return $pdo;
}

/** Current Philippine date-time as a MySQL DATETIME string. */
function now_sql(int $offsetSeconds = 0): string
{
    return date('Y-m-d H:i:s', time() + $offsetSeconds);
}

// ---- 4. Modules --------------------------------------------------------
$autoload = APP_ROOT . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload; // PHPMailer
}
require APP_ROOT . '/php/security.php';
require APP_ROOT . '/php/logger.php';
require APP_ROOT . '/php/crypto.php';
require APP_ROOT . '/php/questions.php';
require APP_ROOT . '/php/validation.php';
require APP_ROOT . '/php/mailer.php';
require APP_ROOT . '/php/otp.php';
require APP_ROOT . '/php/lockout.php';
require APP_ROOT . '/php/session.php';
require APP_ROOT . '/php/captcha.php';
require APP_ROOT . '/php/views/layout.php';
require APP_ROOT . '/php/views/app_shell.php';   // dashboard frame for signed-in pages
require APP_ROOT . '/php/listings.php';          // boarding house listings + approval
