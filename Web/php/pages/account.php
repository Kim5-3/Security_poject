<?php
declare(strict_types=1);

/*
 * /account - the signed-in user's Dashboard. One URL, one dashboard per role
 * (the role comes from the database row of the session user):
 *   renter -> marketplace home: search + newest approved boarding houses
 *   owner  -> statistics of their own listings + items needing attention
 *   admin  -> sent to /admin (approval dashboard)
 */

$user = require_login();
$role = user_role($user);
if ($role === 'admin') {
    redirect('/admin');
}
$pdo = db();

if ($role === 'renter') {
    $stats = $pdo->query(
        "SELECT COUNT(*) AS houses, COALESCE(SUM(available_rooms), 0) AS rooms, MIN(monthly_price) AS min_price
         FROM boarding_houses WHERE status = 'approved'"
    )->fetch();
    [$latest] = listing_search(listing_filters([]), 6);
    $covers = listing_covers(array_column($latest, 'id'));

    app_shell_start('Dashboard', $user, 'dashboard', ['body_class' => 'page-renter-home']);
    ?>
    <section class="lp-hero" aria-labelledby="hero-title">
      <span class="lp-hero-stripes" aria-hidden="true"></span>
      <div class="lp-hero-copy">
        <p class="lp-eyebrow"><?= app_icon('pin') ?>Cabadbaran City boarding houses</p>
        <h1 id="hero-title"><?= e(app_greeting()) ?>, <?= e($user['first_name']) ?>. Find your <span>next home.</span></h1>
        <p>Every boarding house here was reviewed by a BoardMap administrator before it was published.</p>
      </div>
      <form class="lp-search" method="get" action="/listings" role="search">
        <div class="lp-search-field"><label for="hs-q">Boarding house name</label><span class="lp-input-icon"><?= app_icon('search') ?><input id="hs-q" type="search" name="q" maxlength="80" placeholder="e.g. Villa Rosa"></span></div>
        <div class="lp-search-field"><label for="hs-loc">Location</label><span class="lp-input-icon"><?= app_icon('pin') ?><input id="hs-loc" type="search" name="location" maxlength="80" placeholder="Barangay or street"></span></div>
        <div class="lp-search-field lp-search-short"><label for="hs-max">Max price</label>
          <span class="lp-input-icon"><?= app_icon('peso') ?><select id="hs-max" name="max">
            <option value="">any</option>
            <?php foreach ([1500, 2000, 2500, 3000, 4000, 5000, 8000] as $p): ?><option value="<?= $p ?>">up to <?= e(peso($p)) ?></option><?php endforeach; ?>
          </select></span>
        </div>
        <button class="btn btn-primary" type="submit"><?= app_icon('search') ?>Search</button>
      </form>
    </section>

    <section class="lp-stats" aria-label="BoardMap at a glance">
      <article class="lp-stat lp-stat-teal"><span class="lp-stat-icon"><?= app_icon('building') ?></span><div><b><?= e($stats['houses']) ?></b><small>Boarding houses listed</small></div><span class="lp-stat-deco" aria-hidden="true"><?= app_icon('building') ?></span></article>
      <article class="lp-stat lp-stat-blue"><span class="lp-stat-icon"><?= app_icon('bed') ?></span><div><b><?= e($stats['rooms']) ?></b><small>Rooms available now</small></div><span class="lp-stat-deco" aria-hidden="true"><?= app_icon('bed') ?></span></article>
      <article class="lp-stat lp-stat-violet"><span class="lp-stat-icon"><?= app_icon('peso') ?></span><div><b><?= $stats['min_price'] !== null ? e(peso($stats['min_price'])) : '—' ?></b><small>Lowest monthly rent</small></div><span class="lp-stat-deco" aria-hidden="true"><?= app_icon('coins') ?></span></article>
    </section>

    <section class="lp-panel lp-newest" aria-labelledby="new-title">
      <header class="lp-panel-head">
        <h2 id="new-title"><?= app_icon('star') ?>Newest boarding houses</h2>
        <a class="lp-link" href="/listings">Browse all<?= app_icon('arrow') ?></a>
      </header>
      <?php if (!$latest): ?>
        <div class="lp-empty lp-empty-plain"><?= app_icon('home') ?><b>No boarding houses yet</b><p>Approved listings will appear here as soon as owners publish them.</p></div>
      <?php else: ?>
        <div class="lp-grid">
          <?php foreach ($latest as $l): ?><?= listing_card($l, $covers[(int)$l['id']] ?? null) ?><?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
    <?php
    app_shell_end();
    exit;
}

// ---- Owner dashboard ----------------------------------------------------
$stmt = $pdo->prepare("SELECT status, COUNT(*) AS n FROM boarding_houses WHERE owner_id = ? GROUP BY status");
$stmt->execute([$user['id_number']]);
$counts = array_column($stmt->fetchAll(), 'n', 'status');
$total = array_sum($counts);

$stmt = $pdo->prepare("SELECT id, name, rejection_reason, reviewed_at FROM boarding_houses WHERE owner_id = ? AND status = 'rejected' ORDER BY reviewed_at DESC LIMIT 5");
$stmt->execute([$user['id_number']]);
$rejected = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT * FROM boarding_houses WHERE owner_id = ? ORDER BY updated_at DESC, id DESC LIMIT 5');
$stmt->execute([$user['id_number']]);
$recent = $stmt->fetchAll();
$covers = listing_covers(array_column($recent, 'id'));

app_shell_start('Dashboard', $user, 'dashboard');
app_page_head(app_greeting() . ', ' . $user['first_name'], 'Manage your boarding house listings and follow their approval.',
    '<a class="btn btn-primary" href="/owner/listings/new">' . app_icon('plus') . 'Add Boarding House</a>');
?>
    <section class="lp-kpis" aria-label="My listings">
      <article class="lp-kpi"><span class="lp-kpi-icon tone-navy"><?= app_icon('building') ?></span><p>Total Boarding Houses</p><b><?= e($total) ?></b></article>
      <article class="lp-kpi"><span class="lp-kpi-icon tone-ok"><?= app_icon('check') ?></span><p>Approved Listings</p><b><?= e($counts['approved'] ?? 0) ?></b></article>
      <article class="lp-kpi"><span class="lp-kpi-icon tone-warn"><?= app_icon('clock') ?></span><p>Pending Approval</p><b><?= e($counts['pending'] ?? 0) ?></b></article>
      <article class="lp-kpi"><span class="lp-kpi-icon tone-bad"><?= app_icon('x') ?></span><p>Rejected Listings</p><b><?= e($counts['rejected'] ?? 0) ?></b></article>
    </section>

    <?php if ($rejected): ?>
    <section class="lp-panel lp-panel-alert" aria-labelledby="att-title">
      <header class="lp-panel-head"><h2 id="att-title"><?= app_icon('alert') ?>Needs your attention</h2></header>
      <ul class="lp-reasons">
        <?php foreach ($rejected as $r): ?>
          <li>
            <div><b><?= e($r['name']) ?></b><p><span>Reason from the administrator:</span> <?= e($r['rejection_reason']) ?></p></div>
            <a class="btn btn-ghost btn-sm" href="/owner/listings/edit?id=<?= e($r['id']) ?>"><?= app_icon('edit') ?>Correct and resubmit</a>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>

    <section class="lp-panel" aria-labelledby="recent-title">
      <header class="lp-panel-head"><h2 id="recent-title">Recently updated</h2><a class="lp-link" href="/owner/listings">See all<?= app_icon('arrow') ?></a></header>
      <?php if (!$recent): ?>
        <div class="lp-empty"><?= app_icon('building') ?><b>You have no boarding houses yet</b><p>Add your first listing. An administrator will review it before renters can see it.</p><a class="btn btn-primary" href="/owner/listings/new"><?= app_icon('plus') ?>Add Boarding House</a></div>
      <?php else: ?>
        <ul class="lp-rows">
          <?php foreach ($recent as $l): ?>
            <li>
              <?= listing_cover_html($covers[(int)$l['id']] ?? null, $l['name'], 'lp-thumb') ?>
              <div class="lp-row-main"><b><?= e($l['name']) ?></b><small><?= e($l['address']) ?></small></div>
              <span class="lp-row-price"><?= e(peso($l['monthly_price'])) ?><small>/mo</small></span>
              <?= listing_status_badge($l['status']) ?>
              <a class="lp-icon-btn" href="/listings/view?id=<?= e($l['id']) ?>" aria-label="View <?= e($l['name']) ?>"><?= app_icon('eye') ?></a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
<?php
app_shell_end();
