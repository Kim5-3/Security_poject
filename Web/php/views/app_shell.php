<?php
declare(strict_types=1);

/*
 * app_shell.php - the frame shared by the three dashboards
 * (Renter, Boarding House Owner and Administrator).
 *
 * Signed-in pages use a light, clean property-listing look with the same
 * navy / teal brand and the same top header as Home, Log-in and Register.
 * Each role sees only its own sidebar items (app_nav_items); the pages
 * themselves still check the role on the server.
 *
 * Everything here is plain markup: icons are inline SVG (no inline styles or
 * scripts, so the Content-Security-Policy stays strict) and every value that
 * comes from the database goes through e().
 */

/** Small stroke icons (24x24). Unknown names fall back to a dot. */
function app_icon(string $name): string
{
    static $paths = [
        'shield'   => '<path d="M12 3 5 6v5.4c0 4.4 2.9 8.1 7 9.6 4.1-1.5 7-5.2 7-9.6V6l-7-3Z"/><path d="m9 12 2.2 2.2L15.5 10"/>',
        'grid'     => '<rect x="4" y="4" width="7" height="7" rx="1.6"/><rect x="13" y="4" width="7" height="7" rx="1.6"/><rect x="4" y="13" width="7" height="7" rx="1.6"/><rect x="13" y="13" width="7" height="7" rx="1.6"/>',
        'chart'    => '<path d="M4 20h16"/><path d="M7 16v-5M12 16V7M17 16v-8"/>',
        'check'    => '<path d="m5 12.5 4.2 4.2L19 7"/>',
        'list'     => '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',
        'user'     => '<circle cx="12" cy="8.5" r="3.4"/><path d="M5.5 19.5c.7-3.1 3.1-4.8 6.5-4.8s5.8 1.7 6.5 4.8"/>',
        'home'     => '<path d="m4 11 8-6.5 8 6.5"/><path d="M6 9.5V20h12V9.5"/><path d="M10 20v-5h4v5"/>',
        'building' => '<path d="M4 20h16"/><path d="M6 20V6.5L13 4v16"/><path d="M13 9h5v11"/><path d="M9 8.5h1M9 12h1M9 15.5h1M15.5 12h.5M15.5 15.5h.5"/>',
        'key'      => '<circle cx="8" cy="14" r="3.6"/><path d="m10.6 11.4 8.4-8.4M16 6l2.5 2.5M14 8l1.8 1.8"/>',
        'lock'     => '<rect x="5" y="10.5" width="14" height="9.5" rx="2.2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/><path d="M12 14.2v2.4"/>',
        'mail'     => '<rect x="3.5" y="5.5" width="17" height="13" rx="2.4"/><path d="m4.5 7 7.5 6 7.5-6"/>',
        'phone'    => '<path d="M6.5 3.5h3l1.5 4-2 1.3a10.5 10.5 0 0 0 6.2 6.2l1.3-2 4 1.5v3a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 4.5 5.7a2 2 0 0 1 2-2.2Z"/>',
        'pin'      => '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11Z"/><circle cx="12" cy="10" r="2.4"/>',
        'calendar' => '<rect x="4" y="5.5" width="16" height="14.5" rx="2.4"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/>',
        'clock'    => '<circle cx="12" cy="12" r="8.2"/><path d="M12 7.5V12l3 2"/>',
        'alert'    => '<path d="M12 4 2.8 19.5h18.4L12 4Z"/><path d="M12 10v4.2M12 17.2v.3"/>',
        'x'        => '<circle cx="12" cy="12" r="8.2"/><path d="m9.2 9.2 5.6 5.6M14.8 9.2l-5.6 5.6"/>',
        'globe'    => '<circle cx="12" cy="12" r="8.2"/><path d="M3.8 12h16.4M12 3.8c2.3 2.4 3.4 5.1 3.4 8.2s-1.1 5.8-3.4 8.2c-2.3-2.4-3.4-5.1-3.4-8.2S9.7 6.2 12 3.8Z"/>',
        'flag'     => '<path d="M5.5 21V4.5"/><path d="M5.5 5h11l-2 4 2 4h-11"/>',
        'ban'      => '<circle cx="12" cy="12" r="8.2"/><path d="m6.3 6.3 11.4 11.4"/>',
        'send'     => '<path d="M20.5 3.5 10 14"/><path d="m20.5 3.5-6.5 17-4-6.5-6.5-4 17-6.5Z"/>',
        'hash'     => '<path d="M5 9h14M5 15h14M10 4 8.5 20M15.5 4 14 20"/>',
        'bell'     => '<path d="M6.5 16.5V11a5.5 5.5 0 0 1 11 0v5.5l1.5 2H5l1.5-2Z"/><path d="M10 20.5a2 2 0 0 0 4 0"/>',
        'eye'      => '<path d="M2.8 12S6.2 5.8 12 5.8 21.2 12 21.2 12 17.8 18.2 12 18.2 2.8 12 2.8 12Z"/><circle cx="12" cy="12" r="2.8"/>',
        'search'   => '<circle cx="11" cy="11" r="6.3"/><path d="m16 16 4.2 4.2"/>',
        'wallet'   => '<rect x="3.5" y="6" width="17" height="13" rx="2.4"/><path d="M3.5 9.5h17M16 14.2h1.5"/>',
        'doc'      => '<path d="M7 3.5h7l4.5 4.5v12.5H7z"/><path d="M14 3.5V8h4.5M10 12.5h5.5M10 16h5.5"/>',
        'pulse'    => '<path d="M3 12h4l2.5-6 4.5 12 2.5-6H21"/>',
        'logout'   => '<path d="M14 4.5h4.5v15H14"/><path d="M10 8 6 12l4 4M6 12h9.5"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/>',
        'trash'    => '<path d="M4.5 7h15M9.5 7V4.5h5V7M6.5 7l1 13h9l1-13"/>',
        'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'back'     => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'image'    => '<rect x="3.5" y="4.5" width="17" height="15" rx="2.4"/><circle cx="9" cy="10" r="1.8"/><path d="m4 18 5.5-5.5 4 4 2.5-2.5 4 4"/>',
        'bed'      => '<path d="M3.5 18.5V6M3.5 14h17v4.5M20.5 14v-2.5a3 3 0 0 0-3-3H11V14"/><circle cx="7.3" cy="10.5" r="1.8"/>',
        'peso'     => '<path d="M8 20V4h5a4.5 4.5 0 0 1 0 9H8"/><path d="M5.5 8h13M5.5 10.5h13"/>',
        'pause'    => '<circle cx="12" cy="12" r="8.2"/><path d="M10 9v6M14 9v6"/>',
        'star'     => '<path d="m12 3.5 2.6 5.4 5.9.8-4.3 4.1 1 5.8-5.2-2.8-5.2 2.8 1-5.8-4.3-4.1 5.9-.8Z"/>',
        'coins'    => '<ellipse cx="9" cy="7" rx="5.5" ry="2.5"/><path d="M3.5 7v4c0 1.4 2.5 2.5 5.5 2.5s5.5-1.1 5.5-2.5V7"/><path d="M3.5 11v4c0 1.4 2.5 2.5 5.5 2.5"/><path d="M10 15.5c0 1.4 2.5 2.5 5.5 2.5S21 16.9 21 15.5v-4c0-1.4-2.5-2.5-5.5-2.5S10 10.1 10 11.5Z"/><path d="M10 15.5v-4"/>',
        'play'     => '<circle cx="12" cy="12" r="8.2"/><path d="m10 8.8 5 3.2-5 3.2Z"/>',
    ];
    $body = $paths[$name] ?? '<circle cx="12" cy="12" r="3"/>';
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
}

/** "Good morning" / "Good afternoon" / "Good evening" in Philippine time. */
function app_greeting(): string
{
    $h = (int)date('G');
    return $h < 12 ? 'Good morning' : ($h < 18 ? 'Good afternoon' : 'Good evening');
}

/** "just now", "5 minutes ago", "3 days ago". */
function app_time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $s = max(0, time() - strtotime($datetime));
    foreach ([[86400 * 30, 'month'], [86400 * 7, 'week'], [86400, 'day'], [3600, 'hour'], [60, 'minute']] as [$unit, $word]) {
        if ($s >= $unit) {
            $n = intdiv($s, $unit);
            return $n . ' ' . $word . ($n === 1 ? '' : 's') . ' ago';
        }
    }
    return 'just now';
}

/** 09171234567 -> 0917 ••• 4567 */
function app_mask_contact(?string $contact): string
{
    if ($contact === null || strlen($contact) < 8) {
        return 'Unavailable';
    }
    return substr($contact, 0, 4) . ' ••• ' . substr($contact, -4);
}

/** Initials for the avatar. */
function app_initials(array $user): string
{
    return mb_strtoupper(mb_substr($user['first_name'], 0, 1) . mb_substr($user['family_name'], 0, 1));
}

/** Sidebar items per role: [key, href, label, icon]. One place, so every page agrees. */
function app_nav_items(string $role): array
{
    return match ($role) {
        'admin' => [
            ['dashboard', '/admin', 'Dashboard', 'grid'],
            ['approvals', '/admin/approvals', 'Boarding House Approvals', 'check'],
            ['listings', '/admin/listings', 'All Boarding Houses', 'building'],
            ['users', '/admin/users', 'User Accounts', 'user'],
            ['security', '/admin/dashboard', 'Security Monitoring', 'shield'],
        ],
        'owner' => [
            ['dashboard', '/account', 'Dashboard', 'grid'],
            ['mine', '/owner/listings', 'My Boarding Houses', 'building'],
            ['add', '/owner/listings/new', 'Add Boarding House', 'plus'],
            ['profile', '/profile', 'My Profile', 'user'],
        ],
        default => [
            ['dashboard', '/account', 'Dashboard', 'grid'],
            ['browse', '/listings', 'Browse Boarding Houses', 'search'],
            ['profile', '/profile', 'My Profile', 'user'],
        ],
    };
}

/**
 * Opens the signed-in frame: page layout (system bar + header with
 * Home | Log-out, handout 3.2) + a sidebar with this role's pages.
 * $active is the key of the current sidebar item.
 * $opts: scripts, badges [key => number], body_class.
 */
function app_shell_start(string $title, array $user, string $active, array $opts = []): void
{
    $role = user_role($user);
    $roleLabel = ['renter' => 'Renter', 'owner' => 'Boarding House Owner', 'admin' => 'Administrator'][$role];
    $scripts = array_merge(['/js/idle-timeout.js'], $opts['scripts'] ?? []);

    page_start($title, [
        'user' => $user,
        'brand_icon' => '/images/login-brand.svg',
        'body_class' => 'page-app app-' . $role . ' ' . ($opts['body_class'] ?? ''),
        'main_class' => 'app-main-wrap',
        'scripts' => $scripts,
    ]);
    ?>
<div class="app">
  <aside class="app-side" aria-label="<?= e($roleLabel) ?> menu">
    <a class="app-brand" href="/" aria-label="BoardMap Security Portal home">
      <img src="/images/login-brand.svg" alt="" width="84" height="84">
      <b>BoardMap</b>
      <small>Security Portal</small>
    </a>
    <nav class="app-nav" aria-label="<?= e($roleLabel) ?> pages">
      <?php foreach (app_nav_items($role) as [$key, $href, $label, $icon]): $badge = (int)($opts['badges'][$key] ?? 0); ?>
        <a href="<?= e($href) ?>"<?= $key === $active ? ' class="is-active" aria-current="page"' : '' ?>><?= app_icon($icon) ?><span><?= e($label) ?></span><?php if ($badge > 0): ?><b class="app-nav-badge" aria-label="<?= e($badge) ?> waiting"><?= e($badge) ?></b><?php endif; ?></a>
      <?php endforeach; ?>
      <form method="post" action="/logout" class="app-nav-logout">
        <?= csrf_field() ?>
        <button type="submit"><?= app_icon('logout') ?><span>Logout</span></button>
      </form>
    </nav>
    <div class="app-user" title="Signed in">
      <span class="app-avatar" aria-hidden="true"><?= e(app_initials($user)) ?></span>
      <div class="app-profile-text">
        <b><?= e($user['first_name'] . ' ' . $user['family_name']) ?></b>
        <small><?= e($roleLabel) ?></small>
      </div>
    </div>
  </aside>
  <div class="app-main">
<?php
}

function app_shell_end(): void
{
    ?>
  </div>
</div>
<?php
    page_end();
}

/** Page title row used at the top of every signed-in page. */
function app_page_head(string $title, string $sub = '', string $actionsHtml = ''): void
{
    ?>
    <header class="app-head">
      <div>
        <h1><?= e($title) ?></h1>
        <?php if ($sub !== ''): ?><p><?= e($sub) ?></p><?php endif; ?>
      </div>
      <?php if ($actionsHtml !== ''): ?><div class="app-head-actions"><?= $actionsHtml ?></div><?php endif; ?>
    </header>
<?php
}

/** Error text under a field (same pattern as the registration form). */
function app_field_error(string $name, array $errors): string
{
    return isset($errors[$name]) ? '<p class="field-error" id="err-' . e($name) . '">' . e($errors[$name]) . '</p>' : '';
}
