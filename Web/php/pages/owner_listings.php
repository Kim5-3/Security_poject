<?php
declare(strict_types=1);

/*
 * /owner/listings - My Boarding Houses. OWNER ONLY; lists only rows whose
 * owner_id is the session user.
 */

$user = require_role('owner');
$stmt = db()->prepare('SELECT * FROM boarding_houses WHERE owner_id = ? ORDER BY updated_at DESC, id DESC');
$stmt->execute([$user['id_number']]);
$rows = $stmt->fetchAll();
$covers = listing_covers(array_column($rows, 'id'));

app_shell_start('My Boarding Houses', $user, 'mine', ['scripts' => ['/js/listings.js']]);
app_page_head('My Boarding Houses', count($rows) . ' listing' . (count($rows) === 1 ? '' : 's'),
    '<a class="btn btn-primary" href="/owner/listings/new">' . app_icon('plus') . 'Add Boarding House</a>');
?>
    <?php if (!$rows): ?>
      <div class="lp-empty"><?= app_icon('building') ?><b>You have no boarding houses yet</b><p>Add your first listing. It will be reviewed by an administrator before renters can see it.</p><a class="btn btn-primary" href="/owner/listings/new"><?= app_icon('plus') ?>Add Boarding House</a></div>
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
              <p class="lp-loc"><?= app_icon('pin') ?><span><?= e($l['address']) ?></span></p>
              <div class="lp-manage-facts">
                <span class="lp-row-price"><?= e(peso($l['monthly_price'])) ?><small>/month</small></span>
                <?= listing_rooms_badge($l) ?>
              </div>
              <?php if ($l['status'] === 'rejected'): ?>
                <p class="lp-reason-inline"><?= app_icon('alert') ?><span><b>Rejected:</b> <?= e($l['rejection_reason']) ?></span></p>
              <?php elseif ($l['status'] === 'pending'): ?>
                <p class="lp-muted-line"><?= app_icon('clock') ?>Waiting for review since <?= e(format_pht($l['submitted_at'])) ?></p>
              <?php endif; ?>
              <div class="lp-manage-actions">
                <a class="btn btn-ghost btn-sm" href="/listings/view?id=<?= e($id) ?>"><?= app_icon('eye') ?>View</a>
                <a class="btn btn-ghost btn-sm" href="/owner/listings/edit?id=<?= e($id) ?>"><?= app_icon('edit') ?><?= $l['status'] === 'rejected' ? 'Correct and resubmit' : 'Edit' ?></a>
                <?php if (in_array($l['status'], ['approved', 'unavailable'], true)): ?>
                  <form method="post" action="/owner/listings/availability">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($id) ?>">
                    <?php if ($l['status'] === 'approved'): ?>
                      <button class="btn btn-ghost btn-sm" type="submit" name="to" value="unavailable"><?= app_icon('pause') ?>Mark unavailable</button>
                    <?php else: ?>
                      <button class="btn btn-ghost btn-sm" type="submit" name="to" value="approved"><?= app_icon('play') ?>Show to renters again</button>
                    <?php endif; ?>
                  </form>
                <?php endif; ?>
                <form method="post" action="/owner/listings/delete" data-confirm="Delete “<?= e($l['name']) ?>” and all its photos? This cannot be undone.">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($id) ?>">
                  <button class="btn btn-ghost btn-sm lp-danger-text" type="submit"><?= app_icon('trash') ?>Delete</button>
                </form>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
<?php
app_shell_end();
