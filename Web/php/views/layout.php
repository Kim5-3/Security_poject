<?php
declare(strict_types=1);

/*
 * layout.php - the layout every page uses (handout section 3).
 *  - The approved system name appears ABOVE the header.
 *  - Header links sit in the upper-right and follow the log-in state:
 *      visitor pages   Home | Register | Log-in
 *      Log-in page     Home | Register
 *      Register page   Home | Log-in
 *      logged in       Home | Log-out     (Log-out never shown to visitors)
 *  - Footer holds the copyright statement.
 * No inline styles or scripts: CSS comes from css/, JS from js/.
 */

function page_start(string $title, array $opts = []): void
{
    $user = $opts['user'] ?? current_user();
    $nav = $opts['nav'] ?? 'default';
    $bodyClass = $opts['body_class'] ?? '';
    send_no_cache_headers();
    header('Content-Type: text/html; charset=utf-8');

    $links = [];
    if ($user) {
        $links = [['Home', '/']];
    } elseif ($nav === 'login') {
        $links = [['Home', '/'], ['Register', '/register']];
    } elseif ($nav === 'register') {
        $links = [['Home', '/'], ['Log-in', '/login']];
    } else {
        $links = [['Home', '/'], ['Register', '/register'], ['Log-in', '/login']];
    }
    $current = request_path();

    // Authenticated pages carry the idle-timeout values for js/idle-timeout.js.
    $idleAttrs = $user
        ? ' data-idle-seconds="' . IDLE_TIMEOUT_SECONDS . '" data-idle-warning="' . IDLE_WARNING_SECONDS . '" data-csrf="' . e(csrf_token()) . '"'
        : '';
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#102B49">
<title><?= e($title) ?> · <?= e(SYSTEM_NAME) ?></title>
<link rel="icon" type="image/svg+xml" href="/images/shield.svg">
<link rel="stylesheet" href="/css/app.css?v=<?= (int) (@filemtime(__DIR__ . '/../../public/css/app.css') ?: 0) ?>">
<script src="/js/app.js?v=<?= (int) (@filemtime(__DIR__ . '/../../public/js/app.js') ?: 0) ?>" defer></script>
<?php foreach ($opts['scripts'] ?? [] as $script): ?>
<script src="<?= e($script) ?>" defer></script>
<?php endforeach; ?>
</head>
<?php // Validation limits for the browser scripts come from settings.php - one source of truth. ?>
<body class="<?= e($bodyClass) ?>"<?= $idleAttrs ?> data-username-min="<?= USERNAME_MIN ?>" data-username-max="<?= USERNAME_MAX ?>" data-password-min="<?= PASSWORD_MIN ?>" data-password-max="<?= PASSWORD_MAX ?>" data-name-min="<?= NAME_MIN ?>" data-name-max="<?= NAME_MAX ?>">
<a class="skip-link" href="#main">Skip to content</a>
<div class="system-bar">
  <div class="container system-bar-inner">
    <span class="system-name"><img src="/images/shield.svg" alt="" width="18" height="18"><?= e(SYSTEM_NAME) ?></span>
    <span class="system-tagline">Secure Registration, Authentication &amp; Monitoring</span>
  </div>
</div>
<header class="site-header">
  <span class="header-orb" aria-hidden="true">
    <svg viewBox="0 0 132 156" fill="none" focusable="false">
      <path d="M66 8 118 30v52c0 34-22 54-52 66C36 136 14 116 14 82V30L66 8Z" stroke="rgba(90,240,235,.22)" stroke-width="11"/>
      <path d="M66 8 118 30v52c0 34-22 54-52 66C36 136 14 116 14 82V30L66 8Z" stroke="rgba(100,245,238,.62)" stroke-width="2.6"/>
      <rect x="45" y="70" width="42" height="34" rx="8" stroke="#6CF6EE" stroke-width="2.8"/>
      <path d="M54 70v-9a12 12 0 0 1 24 0v9" stroke="#6CF6EE" stroke-width="2.8"/>
      <circle cx="66" cy="85" r="3.4" fill="#6CF6EE"/>
      <path d="M66 88v6" stroke="#6CF6EE" stroke-width="2.8"/>
    </svg>
  </span>
  <div class="container header-inner">
    <a class="brand" href="/" aria-label="<?= e(SYSTEM_NAME) ?> home">
      <img src="<?= e($opts['brand_icon'] ?? '/images/shield.svg') ?>" alt="" width="36" height="36">
      <span class="brand-text"><b>BoardMap</b><small>Security Portal</small></span>
    </a>
    <nav class="header-links" aria-label="Main">
      <?php
      // Visitors always see the same three slots in the same place, so nothing
      // jumps between pages. Only the links handout 3.2 allows are real links;
      // the page you are on is shown as a non-clickable "you are here" pill
      // (e.g. on the Log-in page: Home | Register are links, Log-in is not).
      $slots = $user ? $links : [['Home', '/'], ['Register', '/register'], ['Log-in', '/login']];
      $allowed = array_column($links, 1);
      ?>
      <?php foreach ($slots as [$label, $href]): ?>
        <?php if (!in_array($href, $allowed, true)): ?>
          <?php if ($current === $href): ?>
            <span class="nav-current" aria-current="page" data-nav="<?= e($href) ?>"><?= e($label) ?></span>
          <?php endif; ?>
        <?php elseif (in_array($href, $opts['disabled_links'] ?? [], true)): ?>
          <span class="link-disabled" aria-disabled="true" data-href="<?= e($href) ?>" data-nav="<?= e($href) ?>"><?= e($label) ?></span>
        <?php else: ?>
          <a href="<?= e($href) ?>" data-nav="<?= e($href) ?>"<?= $current === $href ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
      <?php if ($user): ?>
        <form method="post" action="/logout" class="logout-form">
          <?= csrf_field() ?>
          <button type="submit" class="link-button">Log-out</button>
        </form>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main id="main" class="<?= e($opts['main_class'] ?? 'page') ?>">
<?php
    foreach (take_flashes() as $flash) {
        // Notices fade out by themselves (js/app.js); the x closes them sooner.
        echo '<div class="container flash-wrap"><div class="alert alert-' . e($flash['type']) . '" role="status" data-flash>'
            . e($flash['message'])
            . '<button type="button" class="alert-close" aria-label="Close message" data-flash-close>&times;</button></div></div>';
    }
}

function page_end(): void
{
    $year = date('Y');
    ?>
</main>
<footer class="site-footer">
  <div class="container footer-inner">
    <p>&copy; <?= e($year) ?> <?= e(config('copyright_owner', SYSTEM_NAME)) ?>. All rights reserved.</p>
    <p class="footer-links"><a href="/privacy">Privacy Notice</a><span aria-hidden="true">·</span><span>IT 107 · Caraga State University</span></p>
  </div>
</footer>
<div class="idle-modal" id="idle-modal" hidden>
  <div class="idle-dialog" role="alertdialog" aria-modal="true" aria-labelledby="idle-title" aria-describedby="idle-text">
    <div class="idle-icon" aria-hidden="true">⏱</div>
    <h2 id="idle-title">Are you still there?</h2>
    <p id="idle-text">For your security you will be logged out in <b id="idle-count"><?= IDLE_WARNING_SECONDS ?></b> seconds due to inactivity.</p>
    <button type="button" class="btn btn-primary" id="idle-stay">Stay logged in</button>
  </div>
</div>
</body>
</html>
<?php
}

/** A full error page (403, 404, 500) in the normal layout. Never shows technical details. */
function render_error_page(int $code, string $title, string $message): void
{
    if (!headers_sent()) {
        http_response_code($code);
    }
    try {
        $user = current_user(false);
    } catch (Throwable) {
        $user = null;
    }
    page_start($title, ['user' => $user, 'main_class' => 'page page-center']);
    ?>
    <section class="container narrow">
      <div class="card status-card">
        <div class="status-icon status-<?= $code === 404 ? 'info' : 'danger' ?>" aria-hidden="true"><?= $code === 404 ? '?' : '!' ?></div>
        <p class="eyebrow">Error <?= e($code) ?></p>
        <h1><?= e($title) ?></h1>
        <p class="muted"><?= e($message) ?></p>
        <a class="btn btn-primary" href="/">Go to Home</a>
      </div>
    </section>
    <?php
    page_end();
}

// ---- Form helpers (handout 3.3) -----------------------------------------

/** Label ABOVE the input: "First Name*" (red asterisk) or "Middle Name optional" (red word). */
function field_label(string $for, string $label, bool $required): string
{
    $marker = $required
        ? '<span class="req" aria-hidden="true">*</span>'
        : ' <span class="opt">optional</span>';
    return '<label for="' . e($for) . '">' . e($label) . $marker . '</label>';
}

/** The error message directly UNDER its own field. */
function field_error(string $name, array $errors): string
{
    $msg = $errors[$name] ?? '';
    return '<p class="field-error" id="err-' . e($name) . '" data-error-for="' . e($name) . '"' . ($msg === '' ? ' hidden' : '') . '>' . e($msg) . '</p>';
}

/** aria + class attributes for an input that has an error. */
function field_state(string $name, array $errors): string
{
    return ' aria-describedby="err-' . e($name) . '"' . (isset($errors[$name]) ? ' aria-invalid="true" class="is-invalid"' : '');
}

/** CAPTCHA block shared by Log-in, Register and Forgot Password.
 *  "compact" is the one-row dark variant used by the neon Log-in card. */
function captcha_block(string $form, array $errors, string $variant = ''): string
{
    $src = '/captcha?form=' . rawurlencode($form) . '&amp;t=' . bin2hex(random_bytes(4));
    $img = '<img class="captcha-img" src="' . $src . '" data-base="/captcha?form=' . e($form) . '" alt="CAPTCHA: type the characters shown" width="240" height="72">';
    $refresh = '<button type="button" class="btn btn-icon captcha-refresh" aria-label="Load a new CAPTCHA image" title="New image">↻</button>';
    $input = '<input id="captcha" name="captcha" type="text" inputmode="text" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="' . CAPTCHA_LENGTH . '" placeholder="' . ($variant === 'compact' ? 'Security code' : 'Type ' . CAPTCHA_LENGTH . ' characters') . '"' . field_state('captcha', $errors) . '>';

    if ($variant === 'compact') {
        return '<div class="captcha captcha-compact">'
            . '<label class="sr-only" for="captcha">Security check</label>'
            . '<div class="captcha-row">' . $img . $input . $refresh . '</div>'
            . '<p class="hint">Not case-sensitive. Press ↻ for a new code.</p>'
            . field_error('captcha', $errors)
            . '</div>';
    }

    return '<div class="captcha">'
        . field_label('captcha', 'Security check', true)
        . '<div class="captcha-row">' . $img . $refresh . '</div>'
        . $input
        . '<p class="hint">Not case-sensitive. Can’t read it? Press ↻ for a new image.</p>'
        . field_error('captcha', $errors)
        . '</div>';
}

/** Password input with a Show / Hide toggle. */
function password_input(string $id, string $name, string $autocomplete, array $errors, array $extra = []): string
{
    $attrs = '';
    foreach ($extra as $k => $v) {
        $attrs .= ' ' . e($k) . '="' . e($v) . '"';
    }
    return '<div class="password-wrap"><input id="' . e($id) . '" name="' . e($name) . '" type="password" autocomplete="' . e($autocomplete) . '" maxlength="' . PASSWORD_MAX . '"' . $attrs . field_state($name, $errors) . '>'
        . '<button type="button" class="toggle-password" data-target="' . e($id) . '" aria-controls="' . e($id) . '" aria-pressed="false">Show</button></div>';
}

/** Selected attribute helper for dropdowns. */
function selected(string $a, string $b): string
{
    return $a === $b ? ' selected' : '';
}
