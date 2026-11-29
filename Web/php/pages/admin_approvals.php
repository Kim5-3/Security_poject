<?php
declare(strict_types=1);

/* /admin/approvals - Boarding House Approvals: every PENDING listing, oldest first. ADMIN ONLY. */

$admin = require_admin();
$rows = db()->query(
    "SELECT b.*, u.first_name, u.family_name FROM boarding_houses b JOIN users u ON u.id_number = b.owner_id
     WHERE b.status = 'pending' ORDER BY b.submitted_at ASC, b.id ASC"
)->fetchAll();
$covers = listing_covers(array_column($rows, 'id'));

app_shell_start('Boarding House Approvals', $admin, 'approvals', ['badges' => ['approvals' => count($rows)]]);
app_page_head('Boarding House Approvals', count($rows) . ' submission' . (count($rows) === 1 ? '' : 's') . ' waiting for review, oldest first.');
?>
    <?php if (!$rows): ?>
      <div class="lp-empty"><?= app_icon('check') ?><b>All caught up</b><p>There are no boarding houses waiting for approval.</p></div>
    <?php else: ?>
      <div class="lp-manage">
        <?php foreach ($rows as $l): $id = (int)$l['id']; ?>
          <article class="lp-manage-card">
            <a href="/listings/view?id=<?= e($id) ?>" class="lp-manage-media" tabindex="-1" aria-hidden="true"><?= listing_cover_html($covers[$id] ?? null, $l['name'], 'lp-cover') ?></a>
            <div class="lp-manage-body">
              <div class="lp-manage-top">
                <h2><a href="/listings/view?id=<?= e($id) ?>"><?= e($l['name']) ?></a></h2>
                <?= listing_status_badge($l['status']) ?>
              </div>
              <dl class="lp-meta">
                <div><dt>Owner</dt><dd><?= e($l['first_name'] . ' ' . $l['family_name']) ?></dd></div>
                <div><dt>Location</dt><dd><?= e($l['address']) ?></dd></div>
                <div><dt>Monthly price</dt><dd><?= e(peso($l['monthly_price'])) ?></dd></div>
                <div><dt>Submitted</dt><dd><?= e(format_pht($l['submitted_at'])) ?></dd></div>
              </dl>
              <div class="lp-manage-actions">
                <a class="btn btn-ghost btn-sm" href="/listings/view?id=<?= e($id) ?>#review"><?= app_icon('eye') ?>View Details</a>
                <?= admin_decision_forms($id, 'list') ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
<?php
app_shell_end();
