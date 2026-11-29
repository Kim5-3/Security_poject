<?php
declare(strict_types=1);

/*
 * /listings/view?id=N - Boarding house details.
 *   renter / anyone signed in : approved listings only
 *   owner                     : also their OWN listing in any status (+ actions)
 *   admin                     : every listing (+ Approve / Reject when pending)
 * A listing the user may not see answers "Page Not Found" - the same as an
 * id that does not exist, so nobody can probe for hidden listings.
 */

$user = require_login();
$role = user_role($user);
$id = preg_match('/^\d{1,9}$/', (string)($_GET['id'] ?? '')) ? (int)$_GET['id'] : 0;
$l = $id ? listing_find($id) : null;
if (!$l || !listing_can_view($l, $user)) {
    if ($l) {
        log_event('LISTING_ACCESS_DENIED', $user['username'], $user['id_number'], "Tried to view listing $id (" . $l['status'] . ')');
    }
    render_error_page(404, 'Page Not Found', 'The page you are looking for does not exist.');
    exit;
}
$isOwner = $l['owner_id'] === $user['id_number'];
$isAdmin = $role === 'admin';
$photos = $l['photos'];
$amen = listing_amenity_keys($l['amenities']);
$active = $isAdmin ? ($l['status'] === 'pending' ? 'approvals' : 'listings') : ($isOwner ? 'mine' : 'browse');
$back = $isAdmin ? ($l['status'] === 'pending' ? '/admin/approvals' : '/admin/listings') : ($isOwner ? '/owner/listings' : '/listings');
$errors = $_SESSION['decision_errors'] ?? [];
unset($_SESSION['decision_errors']);

app_shell_start($l['name'], $user, $active, ['scripts' => ['/js/listings.js']]);
?>
    <a class="lp-back" href="<?= e($back) ?>"><?= app_icon('back') ?>Back</a>

    <?php if ($isOwner || $isAdmin): ?>
      <div class="lp-statusbar lp-statusbar-<?= e($l['status']) ?>">
        <div>
          <?= listing_status_badge($l['status']) ?>
          <span>
            <?php if ($l['status'] === 'pending'): ?>Submitted <?= e(format_pht($l['submitted_at'])) ?>. Renters cannot see it until an administrator approves it.
            <?php elseif ($l['status'] === 'approved'): ?>Visible to renters since <?= e(format_pht($l['approved_at'])) ?>.
            <?php elseif ($l['status'] === 'unavailable'): ?>Hidden from renters by the owner.
            <?php else: ?>Not visible to renters. Reviewed <?= e(format_pht($l['reviewed_at'])) ?>.
            <?php endif; ?>
          </span>
        </div>
        <?php if ($isOwner): ?>
          <div class="lp-statusbar-actions">
            <a class="btn btn-ghost btn-sm" href="/owner/listings/edit?id=<?= e($l['id']) ?>"><?= app_icon('edit') ?><?= $l['status'] === 'rejected' ? 'Correct and resubmit' : 'Edit' ?></a>
          </div>
        <?php endif; ?>
      </div>
      <?php if ($l['status'] === 'rejected' && $l['rejection_reason']): ?>
        <div class="lp-reason"><?= app_icon('alert') ?><div><b>Reason for rejection</b><p><?= e($l['rejection_reason']) ?></p></div></div>
      <?php endif; ?>
    <?php endif; ?>

    <div class="lp-detail">
      <div class="lp-detail-main">
        <section class="lp-gallery" aria-label="Photos">
          <?php if ($photos): ?>
            <img class="lp-gallery-main" id="gallery-main" src="/photo?id=<?= e($photos[0]['id']) ?>" alt="<?= e($l['name']) ?> photo 1 of <?= e(count($photos)) ?>" width="<?= e($photos[0]['width']) ?>" height="<?= e($photos[0]['height']) ?>">
            <?php if (count($photos) > 1): ?>
              <div class="lp-thumbs">
                <?php foreach ($photos as $i => $p): ?>
                  <a href="/photo?id=<?= e($p['id']) ?>" class="lp-thumb-btn<?= $i === 0 ? ' is-active' : '' ?>" data-gallery="<?= e($p['id']) ?>" data-alt="<?= e($l['name']) ?> photo <?= e($i + 1) ?> of <?= e(count($photos)) ?>" aria-label="Show photo <?= e($i + 1) ?>"><img src="/photo?id=<?= e($p['id']) ?>" alt="" loading="lazy" width="120" height="80"></a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          <?php else: ?>
            <?= listing_cover_html(null, $l['name'], 'lp-gallery-main') ?>
          <?php endif; ?>
        </section>

        <section class="lp-panel">
          <h1 class="lp-title"><?= e($l['name']) ?></h1>
          <p class="lp-loc lp-loc-lg"><?= app_icon('pin') ?><span><?= e($l['address']) ?></span></p>
          <h2 class="lp-h">About this boarding house</h2>
          <p class="lp-body"><?= nl2br(e($l['description'])) ?></p>
          <h2 class="lp-h">Amenities and facilities</h2>
          <ul class="lp-amen">
            <?php foreach ($amen as $k): ?><li><?= app_icon('check') ?><?= e(LISTING_AMENITIES[$k]) ?></li><?php endforeach; ?>
          </ul>
          <h2 class="lp-h">House rules</h2>
          <p class="lp-body lp-rules"><?= nl2br(e($l['house_rules'])) ?></p>
        </section>
      </div>

      <aside class="lp-detail-side">
        <section class="lp-panel lp-pricebox">
          <p class="lp-big-price"><?= e(peso($l['monthly_price'])) ?><small> / month</small></p>
          <?= listing_rooms_badge($l) ?>
          <dl class="lp-facts">
            <div><dt>Number of rooms</dt><dd><?= e($l['total_rooms']) ?></dd></div>
            <div><dt>Available rooms</dt><dd><?= e($l['available_rooms']) ?></dd></div>
          </dl>
        </section>

        <section class="lp-panel">
          <h2 class="lp-h lp-h-first">Contact the owner</h2>
          <p class="lp-owner"><span class="lp-avatar-sm" aria-hidden="true"><?= e(mb_substr($l['owner_first'], 0, 1) . mb_substr($l['owner_last'], 0, 1)) ?></span><b><?= e($l['owner_first'] . ' ' . $l['owner_last']) ?></b></p>
          <ul class="lp-contact">
            <li><?= app_icon('phone') ?><a href="tel:<?= e($l['contact_phone']) ?>"><?= e($l['contact_phone']) ?></a></li>
            <?php if ($l['contact_email']): ?><li><?= app_icon('mail') ?><a href="mailto:<?= e($l['contact_email']) ?>"><?= e($l['contact_email']) ?></a></li><?php endif; ?>
          </ul>
          <p class="lp-small">Contact details are shown only to signed-in BoardMap members. Visit the room before paying any deposit.</p>
        </section>

        <?php if ($isAdmin && $l['status'] === 'pending'): ?>
        <section class="lp-panel lp-review" id="review" aria-labelledby="rev-title">
          <h2 class="lp-h lp-h-first" id="rev-title">Review this submission</h2>
          <p class="lp-small">Check that the name, address, price, photos and rules are complete and appropriate.</p>
          <form method="post" action="/admin/listings/decision">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($l['id']) ?>">
            <input type="hidden" name="return" value="view">
            <button class="btn btn-success btn-block" type="submit" name="decision" value="approve"><?= app_icon('check') ?>Approve listing</button>
          </form>
          <form method="post" action="/admin/listings/decision" class="lp-reject-form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($l['id']) ?>">
            <input type="hidden" name="return" value="view">
            <label for="reason">Reason for rejection<span class="req" aria-hidden="true">*</span></label>
            <textarea id="reason" name="reason" rows="3" maxlength="500" required minlength="10" placeholder="Tell the owner exactly what to fix"<?= isset($errors['reason']) ? ' aria-invalid="true" class="is-invalid"' : '' ?>></textarea>
            <?= app_field_error('reason', $errors) ?>
            <button class="btn btn-danger btn-block" type="submit" name="decision" value="reject"><?= app_icon('x') ?>Reject listing</button>
          </form>
        </section>
        <?php endif; ?>

        <?php if ($isAdmin && $l['reviewed_at']): ?>
          <p class="lp-small lp-audit">Last decision: <?= e(LISTING_STATUS_LABELS[$l['status']] ?? $l['status']) ?> on <?= e(format_pht($l['reviewed_at'])) ?>. Submitted by <?= e($l['owner_username']) ?>.</p>
        <?php endif; ?>
      </aside>
    </div>
<?php
app_shell_end();
