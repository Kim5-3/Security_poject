<?php
$role = (string)$user['role'];
$nameParts = preg_split('/\s+/u', trim((string)$user['full_name'])) ?: [];
$firstName = $nameParts[0] ?? 'there';
$initials = mb_strtoupper(mb_substr((string)$user['full_name'], 0, 1));
$home = rtrim($base, '/');
$navGroups = match ($role) {
  'admin' => [
    'CONTROL' => [['overview','Overview'],['security','Security monitoring'],['security-flags','Security flags'],['ip-monitoring','IP monitoring'],['activity','Activity log'],['accounts','User accounts'],['system','System status']],
    'WORKSPACE' => [['listings','Listing moderation'],['reports','Support reports'],['notifications','Notifications'],['profile','Profile & security']],
  ],
  'owner' => [
    'ACCOUNT' => [['overview','Account overview'],['security','Account security'],['activity','Security activity'],['profile','My profile']],
    'WORKSPACE' => [['owner-listings','My listings'],['owner-create','Create listing'],['owner-inquiries','Inquiries'],['notifications','Notifications']],
  ],
  default => [
    'ACCOUNT' => [['overview','Account overview'],['security','Account security'],['activity','Security activity'],['profile','My profile']],
    'BOARDMAP' => [['browse','Explore'],['recommendations','For you'],['favorites','Saved places'],['my-inquiries','Inquiries'],['reports','Support reports'],['notifications','Notifications']],
  ],
};
$dashboardTitle = $role === 'admin' ? 'Security control center' : ($role === 'owner' ? 'Your account' : 'Account overview');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f6f8fb">
  <title><?= htmlspecialchars($dashboardTitle . ' · BoardMap-Security', ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/app.css">
  <link rel="stylesheet" href="../assets/theme.css">
  <script src="../assets/dashboard.js" defer></script>
</head>
<body class="dashboard-page" data-role="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>" data-app-base="<?= htmlspecialchars($home, ENT_QUOTES, 'UTF-8') ?>">
<div class="dashboard-layout">
  <aside class="dashboard-sidebar" id="dashboard-sidebar">
    <a class="dashboard-brand" href="<?= htmlspecialchars(($home ?: '') . '/', ENT_QUOTES, 'UTF-8') ?>"><img src="../assets/boardmap_logo.png" alt=""><span>BoardMap<small>SECURITY</small></span></a>
    <div class="sidebar-context"><span class="context-mark"><?= $role === 'admin' ? 'S' : 'A' ?></span><span><b><?= $role === 'admin' ? 'Security center' : 'Account space' ?></b><small><?= htmlspecialchars(ucfirst($role), ENT_QUOTES, 'UTF-8') ?> access</small></span></div>
    <nav class="dashboard-nav" aria-label="Dashboard navigation">
      <?php foreach ($navGroups as $group => $items): ?>
        <div class="nav-group"><p><?= htmlspecialchars($group, ENT_QUOTES, 'UTF-8') ?></p>
          <?php foreach ($items as [$panel, $label]): ?>
            <button type="button" data-panel="<?= htmlspecialchars($panel, ENT_QUOTES, 'UTF-8') ?>"><span class="nav-glyph" aria-hidden="true"><?= htmlspecialchars(str_pad((string)(array_search([$panel,$label], $items, true)+1),2,'0',STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?></span><span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span></button>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
      <a href="<?= htmlspecialchars(($home ?: '') . '/', ENT_QUOTES, 'UTF-8') ?>"><span class="nav-glyph" aria-hidden="true">↗</span> Public home</a>
      <button id="logout" type="button"><span class="nav-glyph" aria-hidden="true">↪</span> Sign out</button>
    </div>
  </aside>

  <main class="dashboard-main">
    <header class="dashboard-topbar">
      <button class="sidebar-toggle" id="sidebar-toggle" type="button" aria-label="Toggle navigation" aria-expanded="true">☰</button>
      <div class="topbar-title"><span>BOARDMAP-SECURITY</span><b><?= htmlspecialchars($dashboardTitle, ENT_QUOTES, 'UTF-8') ?></b></div>
      <div class="topbar-tools"><button class="topbar-notify" id="notification-toggle" data-open-panel="notifications" type="button" aria-label="Open notifications">○<span id="notification-count" hidden></span></button><span class="topbar-date"><?= htmlspecialchars(date('F j, Y'), ENT_QUOTES, 'UTF-8') ?></span><button class="profile-menu-toggle" id="profile-menu-toggle" type="button" aria-expanded="false" aria-controls="profile-menu"><span class="profile-avatar"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></span><span class="profile-summary"><b><?= htmlspecialchars((string)$user['full_name'], ENT_QUOTES, 'UTF-8') ?></b><small><?= htmlspecialchars(ucfirst($role), ENT_QUOTES, 'UTF-8') ?></small></span><span class="profile-chevron" aria-hidden="true">⌄</span></button><div class="profile-menu" id="profile-menu" hidden><p>Signed in as <?= htmlspecialchars(ucfirst($role), ENT_QUOTES, 'UTF-8') ?></p><button type="button" data-open-panel="profile">Profile &amp; security</button><button type="button" id="logout-menu">Sign out</button></div></div>
    </header>
    <div class="dashboard-content">
      <div class="dashboard-notice" id="dashboard-status" role="status" aria-live="polite"></div>
      <?php if ($role === 'admin'): ?>
        <section class="dashboard-panel" id="panel-overview">
          <div class="welcome-heading"><div><p class="eyebrow">ADMINISTRATOR / OVERVIEW</p><h1>Security, at a glance.</h1><p>Review authentication activity and account protection events from across the system.</p></div><span class="role-tag"><i></i> Admin workspace</span></div>
          <div class="admin-stat-grid" id="security-overview"><div class="loading-state">Loading live security records…</div></div>
          <div class="dashboard-columns"><article class="surface-panel"><div class="surface-heading"><div><p class="eyebrow">ACTIVITY</p><h2>Recent security events</h2></div><button class="subtle-action" data-open-panel="activity" type="button">View activity</button></div><div class="table-scroll" id="admin-events-preview"></div></article><article class="surface-panel system-summary"><div class="surface-heading"><div><p class="eyebrow">SERVICE HEALTH</p><h2>System status</h2></div><span class="live-indicator"><i></i> LIVE CHECK</span></div><div id="system-status-preview" class="status-list"><div class="loading-state">Checking service readiness…</div></div><button class="text-button" data-open-panel="system" type="button">View system status <span>→</span></button></article></div>
        </section>
        <section class="dashboard-panel" id="panel-security" hidden>
          <div class="panel-heading"><p class="eyebrow">AUTHENTICATION DEFENSE</p><h1>Security monitoring</h1><p>Current lockouts and authentication events, sourced from the security records.</p></div>
          <div class="admin-stat-grid" id="admin-security-overview"></div>
          <div class="security-records"><div id="security-lockouts"></div><div class="surface-panel"><div class="surface-heading"><div><p class="eyebrow">EVENT STREAM</p><h2>Authentication events</h2></div><label class="filter-label">Event type <select id="security-event-filter"><option>All</option><option>login_failed</option><option>login_success</option><option>otp_sent</option><option>otp_failed</option><option>account_verified</option><option>captcha_failed</option></select></label></div><div class="table-scroll" id="admin-events"></div></div></div>
        </section>
        <section class="dashboard-panel" id="panel-security-flags" hidden><div class="panel-heading"><p class="eyebrow">ACTIVE PROTECTION SIGNALS</p><h1>Security flags</h1><p>Current account or network lockouts and recent OTP failure records. Indicators come from saved security events.</p></div><div id="security-flags-list" class="flag-list"></div></section>
        <section class="dashboard-panel" id="panel-ip-monitoring" hidden><div class="panel-heading"><p class="eyebrow">NETWORK PROTECTION</p><h1>IP monitoring</h1><p>Network identifiers are shown only as keyed hashes in this view.</p></div><div id="ip-monitoring-list" class="surface-panel"></div></section>
        <section class="dashboard-panel" id="panel-activity" hidden><div class="panel-heading"><p class="eyebrow">AUDIT TRAIL</p><h1>Activity log</h1><p>Read-only authentication and security events recorded by the application.</p></div><div class="surface-panel table-scroll" id="admin-activity"></div></section>
        <section class="dashboard-panel" id="panel-accounts" hidden><div class="panel-heading"><p class="eyebrow">ACCESS DIRECTORY</p><h1>User accounts</h1><p>Account records and email verification status.</p></div><div class="surface-panel table-scroll" id="admin-users"></div></section>
        <section class="dashboard-panel" id="panel-system" hidden><div class="panel-heading"><p class="eyebrow">SERVICE READINESS</p><h1>System status</h1><p>Live checks reported by the application. Services without a health endpoint are not shown as healthy.</p></div><div id="system-status-full" class="status-grid"></div></section>
        <section class="dashboard-panel" id="panel-listings" hidden><div class="panel-heading"><p class="eyebrow">WORKSPACE</p><h1>Listing moderation</h1></div><div id="admin-listings" class="content-grid"></div></section>
        <section class="dashboard-panel" id="panel-reports" hidden><div class="panel-heading"><p class="eyebrow">WORKSPACE</p><h1>Support reports</h1></div><div id="admin-reports"></div></section>
        <section class="dashboard-panel" id="panel-notifications" hidden><div class="panel-heading"><p class="eyebrow">UPDATES</p><h1>Notifications</h1></div><div id="notifications" class="content-grid"></div></section>
        <section class="dashboard-panel" id="panel-profile" hidden><div class="panel-heading"><p class="eyebrow">YOUR ACCOUNT</p><h1>Profile &amp; security</h1></div><?php require __DIR__ . '/dashboard_profile.php'; ?></section>
      <?php elseif ($role === 'owner'): ?>
        <section class="dashboard-panel" id="panel-overview">
          <div class="welcome-heading owner-welcome"><div><p class="eyebrow">PERSONAL ACCOUNT / OWNER</p><h1>Welcome back, <?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?>.</h1><p>Manage your account and keep your information secure.</p></div><span class="welcome-monogram"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></span></div>
          <div class="account-facts" id="account-facts"><div class="loading-state">Loading your account details…</div></div>
          <div class="dashboard-columns owner-columns"><article class="surface-panel security-status-panel"><div class="surface-heading"><div><p class="eyebrow">ACCOUNT PROTECTION</p><h2>Your security status</h2></div><span class="status-pill status-neutral" id="account-security-badge">Checking</span></div><div id="owner-security-status" class="status-list"><div class="loading-state">Checking your current session…</div></div><button class="text-button" data-open-panel="security" type="button">Review account security <span>→</span></button></article><article class="surface-panel quick-actions"><div class="surface-heading"><div><p class="eyebrow">QUICK ACTIONS</p><h2>Account shortcuts</h2></div></div><button data-open-panel="profile" type="button"><span>01</span><b>View my profile</b><i>→</i></button><button data-open-panel="security" type="button"><span>02</span><b>Change password</b><i>→</i></button><button data-open-panel="activity" type="button"><span>03</span><b>Security activity</b><i>→</i></button></article></div>
          <article class="surface-panel activity-panel"><div class="surface-heading"><div><p class="eyebrow">RECENT ACCOUNT EVENTS</p><h2>Security activity</h2></div><span class="small-note">Your account only</span></div><div id="personal-activity" class="empty-state"><span>◷</span><p>Personal event history is not exposed by the current application service.</p></div></article>
        </section>
        <section class="dashboard-panel" id="panel-security" hidden><div class="panel-heading"><p class="eyebrow">PERSONAL ACCOUNT</p><h1>Account security</h1><p>Manage the credentials and recovery methods linked to your account.</p></div><div class="security-status-panel surface-panel"><div id="owner-security-status-detail" class="status-list"></div></div><div class="security-forms"><?php require __DIR__ . '/dashboard_security_forms.php'; ?></div></section>
        <section class="dashboard-panel" id="panel-activity" hidden><div class="panel-heading"><p class="eyebrow">YOUR ACCOUNT ONLY</p><h1>Security activity</h1><p>Personal sign-in event history is not currently available from the application service.</p></div><div class="surface-panel empty-state"><span>◷</span><p>There are no personal security events available to display.</p></div></section>
        <section class="dashboard-panel" id="panel-profile" hidden><div class="panel-heading"><p class="eyebrow">PERSONAL DETAILS</p><h1>My profile</h1></div><?php require __DIR__ . '/dashboard_profile.php'; ?></section>
        <section class="dashboard-panel" id="panel-owner-listings" hidden><div class="panel-heading"><p class="eyebrow">BOARDMAP WORKSPACE</p><h1>My listings</h1></div><div id="owner-listings" class="content-grid"></div></section>
        <section class="dashboard-panel" id="panel-owner-create" hidden><div class="panel-heading"><p class="eyebrow">BOARDMAP WORKSPACE</p><h1>Create listing</h1></div><?php require __DIR__ . '/dashboard_owner_create.php'; ?></section>
        <section class="dashboard-panel" id="panel-owner-inquiries" hidden><div class="panel-heading"><p class="eyebrow">BOARDMAP WORKSPACE</p><h1>Inquiries</h1></div><div id="owner-inquiries"></div></section>
        <section class="dashboard-panel" id="panel-notifications" hidden><div class="panel-heading"><p class="eyebrow">UPDATES</p><h1>Notifications</h1></div><div id="notifications" class="content-grid"></div></section>
      <?php else: ?>
        <section class="dashboard-panel" id="panel-overview">
          <div class="welcome-heading owner-welcome"><div><p class="eyebrow">PERSONAL ACCOUNT / RENTER</p><h1>Welcome back, <?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?>.</h1><p>Manage your account and keep your information secure.</p></div><span class="welcome-monogram"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></span></div>
          <div class="account-facts" id="account-facts"><div class="loading-state">Loading your account details…</div></div>
          <div class="dashboard-columns owner-columns"><article class="surface-panel security-status-panel"><div class="surface-heading"><div><p class="eyebrow">ACCOUNT PROTECTION</p><h2>Your security status</h2></div><span class="status-pill status-neutral" id="account-security-badge">Checking</span></div><div id="owner-security-status" class="status-list"><div class="loading-state">Checking your current session…</div></div><button class="text-button" data-open-panel="security" type="button">Review account security <span>→</span></button></article><article class="surface-panel quick-actions"><div class="surface-heading"><div><p class="eyebrow">QUICK ACTIONS</p><h2>Account shortcuts</h2></div></div><button data-open-panel="profile" type="button"><span>01</span><b>View my profile</b><i>→</i></button><button data-open-panel="security" type="button"><span>02</span><b>Change password</b><i>→</i></button><button data-open-panel="activity" type="button"><span>03</span><b>Security activity</b><i>→</i></button></article></div>
          <article class="surface-panel activity-panel"><div class="surface-heading"><div><p class="eyebrow">RECENT ACCOUNT EVENTS</p><h2>Security activity</h2></div><span class="small-note">Your account only</span></div><div id="personal-activity" class="empty-state"><span>◷</span><p>Personal event history is not exposed by the current application service.</p></div></article>
        </section>
        <section class="dashboard-panel" id="panel-security" hidden><div class="panel-heading"><p class="eyebrow">PERSONAL ACCOUNT</p><h1>Account security</h1><p>Manage the credentials and recovery methods linked to your account.</p></div><div class="security-status-panel surface-panel"><div id="owner-security-status-detail" class="status-list"></div></div><div class="security-forms"><?php require __DIR__ . '/dashboard_security_forms.php'; ?></div></section>
        <section class="dashboard-panel" id="panel-activity" hidden><div class="panel-heading"><p class="eyebrow">YOUR ACCOUNT ONLY</p><h1>Security activity</h1><p>Personal sign-in event history is not currently available from the application service.</p></div><div class="surface-panel empty-state"><span>◷</span><p>There are no personal security events available to display.</p></div></section>
        <section class="dashboard-panel" id="panel-profile" hidden><div class="panel-heading"><p class="eyebrow">PERSONAL DETAILS</p><h1>My profile</h1></div><?php require __DIR__ . '/dashboard_profile.php'; ?></section>
        <section class="dashboard-panel" id="panel-browse" hidden><div class="panel-heading"><p class="eyebrow">BOARDMAP WORKSPACE</p><h1>Explore</h1></div><form id="search-form" class="inline-form"><input name="search" placeholder="Name or location"><input name="page_size" type="hidden" value="100"><button class="primary">Search</button></form><form id="map-search" class="inline-form"><label>Map latitude<input name="latitude" type="number" step="any" value="9.12"></label><label>Map longitude<input name="longitude" type="number" step="any" value="125.53"></label><label>Radius km<input name="radius_km" type="number" min="1" max="50" value="15"></label><label>Minimum price<input name="min_price" type="number" min="0" step="100"></label><label>Maximum price<input name="max_price" type="number" min="0" step="100"></label><label>Room type<input name="room_type" maxlength="40"></label><label>Amenities<input name="amenities" placeholder="Wi-Fi, laundry"></label><button>Search map area</button></form><iframe id="map-frame" title="OpenStreetMap boarding house area" loading="lazy" src="https://www.openstreetmap.org/export/embed.html?bbox=125.43%2C9.02%2C125.63%2C9.22&amp;layer=mapnik" referrerpolicy="no-referrer" class="map-frame"></iframe><div id="house-list" class="content-grid"></div></section>
        <section class="dashboard-panel" id="panel-recommendations" hidden><div class="panel-heading"><p class="eyebrow">BOARDMAP WORKSPACE</p><h1>For you</h1></div><p>Matches use active listings and the search criteria you provide.</p><form id="recommendation-form" class="inline-form"><label>Minimum budget<input name="min_price" type="number" min="0" step="100"></label><label>Maximum budget<input name="max_price" type="number" min="0" step="100"></label><label>Room type<input name="room_type" maxlength="40"></label><label>Location<input name="location" maxlength="240"></label><label>Amenities<input name="amenities" maxlength="500"></label><button class="primary">Update matches</button><label>Sort<select id="recommendation-sort"><option>Best match</option><option>Price: Low to High</option><option>Price: High to Low</option><option>Availability</option></select></label><button id="compare-houses" type="button">Compare selected (up to 3)</button></form><div id="recommendations" class="content-grid"></div></section>
        <section class="dashboard-panel" id="panel-favorites" hidden><div class="panel-heading"><p class="eyebrow">BOARDMAP WORKSPACE</p><h1>Saved places</h1></div><div id="favorites" class="content-grid"></div></section>
        <section class="dashboard-panel" id="panel-my-inquiries" hidden><div class="panel-heading"><p class="eyebrow">BOARDMAP WORKSPACE</p><h1>Your inquiries</h1></div><div id="my-inquiries"></div></section>
        <section class="dashboard-panel" id="panel-reports" hidden><div class="panel-heading"><p class="eyebrow">ACCOUNT SUPPORT</p><h1>Support reports</h1></div><form id="report-form" enctype="multipart/form-data"><label>Category<input name="category" maxlength="60" required></label><label>Subject<input name="subject" maxlength="100" required></label><label>Description<textarea name="description" minlength="10" maxlength="10000" required></textarea></label><label>Attachment<input type="file" name="attachment" accept="application/pdf,image/jpeg,image/png,image/webp"></label><button class="primary">Submit report</button></form><div id="my-reports"></div></section>
        <section class="dashboard-panel" id="panel-notifications" hidden><div class="panel-heading"><p class="eyebrow">UPDATES</p><h1>Notifications</h1></div><div id="notifications" class="content-grid"></div></section>
      <?php endif; ?>
    </div>
    <footer class="dashboard-footer"><span>BoardMap-Security</span><span>Account protection with clear controls.</span></footer>
  </main>
</div>
</body>
</html>

