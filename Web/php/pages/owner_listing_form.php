<?php
declare(strict_types=1);

/*
 * /owner/listings/new and /owner/listings/edit?id=N - Add / Edit Boarding House.
 * OWNER ONLY. The owner is always the session user: no owner id is ever
 * read from the form, and an edit loads the row WHERE id = ? AND owner_id = ?
 * so nobody can edit another owner's listing (that answers Page Not Found
 * and is logged as LISTING_ACCESS_DENIED).
 *
 * Approval behaviour
 *   new listing                          -> pending
 *   rejected listing saved               -> pending again (resubmitted)
 *   approved / unavailable, any field in
 *   LISTING_REVIEW_FIELDS or photos changed -> pending (back to review)
 *   approved, only Available rooms changed -> stays approved
 */

$user = require_role('owner');
$pdo = db();
$isEdit = request_path() === '/owner/listings/edit';
$listing = null;
if ($isEdit) {
    $id = preg_match('/^\d{1,9}$/', (string)($_GET['id'] ?? '')) ? (int)$_GET['id'] : 0;
    $stmt = $pdo->prepare('SELECT * FROM boarding_houses WHERE id = ? AND owner_id = ?');
    $stmt->execute([$id, $user['id_number']]);
    $listing = $stmt->fetch() ?: null;
    if (!$listing) {
        log_event('LISTING_ACCESS_DENIED', $user['username'], $user['id_number'], "Tried to edit listing $id");
        render_error_page(404, 'Page Not Found', 'The page you are looking for does not exist.');
        exit;
    }
}
$photos = $listing ? listing_photos((int)$listing['id']) : [];
$errors = [];
$values = $listing ?? [
    'name' => '', 'address' => '', 'monthly_price' => '', 'description' => '', 'total_rooms' => '', 'available_rooms' => '',
    'amenities' => '', 'house_rules' => '', 'contact_phone' => '', 'contact_email' => '',
];
if (!$listing) {
    $values['contact_phone'] = (string)(decrypt_field($user['contact_number_enc']) ?? '');
    $values['contact_email'] = $user['email'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$clean, $errors] = listing_validate($_POST);
    $values = array_merge($values, $clean, ['monthly_price' => post('monthly_price'), 'total_rooms' => post('total_rooms'), 'available_rooms' => post('available_rooms')]);

    // Photos to remove: only ids that belong to THIS listing count.
    $ownIds = array_map('intval', array_column($photos, 'id'));
    $remove = array_values(array_intersect($ownIds, array_map('intval', array_filter((array)($_POST['remove_photos'] ?? []), 'is_string'))));
    $files = uploaded_files('photos');
    $remaining = count($photos) - count($remove);
    if ($remaining + count($files) < 1) {
        $errors['photos'] = 'Add at least one photo of the boarding house.';
    }

    $saved = [];
    if (!$errors && $files) {
        [$saved, $photoError] = listing_process_photos($files, $remaining);
        if ($photoError) {
            $errors['photos'] = $photoError;
            log_event('UPLOAD_REJECTED', $user['username'], $user['id_number'], mb_substr($photoError, 0, 400));
        }
    }

    if (!$errors) {
        $now = now_sql();
        $wasStatus = $listing['status'] ?? null;
        $changed = !$listing || $saved || $remove;
        foreach (LISTING_REVIEW_FIELDS as $k) {
            if ($listing && (string)$listing[$k] !== (string)($clean[$k] ?? '')) {
                $changed = true;
            }
        }
        $status = match (true) {
            !$listing => 'pending',
            $wasStatus === 'rejected' => 'pending',
            in_array($wasStatus, ['approved', 'unavailable'], true) && $changed => 'pending',
            default => $wasStatus,
        };
        try {
            $pdo->beginTransaction();
            if (!$listing) {
                $pdo->prepare(
                    'INSERT INTO boarding_houses (owner_id, name, address, monthly_price, description, total_rooms, available_rooms, amenities,
                     house_rules, contact_phone, contact_email, status, submitted_at, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$user['id_number'], $clean['name'], $clean['address'], $clean['monthly_price'], $clean['description'], $clean['total_rooms'],
                    $clean['available_rooms'], $clean['amenities'], $clean['house_rules'], $clean['contact_phone'], $clean['contact_email'], 'pending', $now, $now, $now]);
                $houseId = (int)$pdo->lastInsertId();
            } else {
                $houseId = (int)$listing['id'];
                $resubmit = $status === 'pending' && $wasStatus !== 'pending';
                $pdo->prepare(
                    'UPDATE boarding_houses SET name = ?, address = ?, monthly_price = ?, description = ?, total_rooms = ?, available_rooms = ?, amenities = ?,
                     house_rules = ?, contact_phone = ?, contact_email = ?, status = ?, submitted_at = ?, updated_at = ?
                     WHERE id = ? AND owner_id = ?'
                )->execute([$clean['name'], $clean['address'], $clean['monthly_price'], $clean['description'], $clean['total_rooms'], $clean['available_rooms'],
                    $clean['amenities'], $clean['house_rules'], $clean['contact_phone'], $clean['contact_email'], $status,
                    $resubmit ? $now : $listing['submitted_at'], $now, $houseId, $user['id_number']]);
            }
            if ($remove) {
                $marks = implode(',', array_fill(0, count($remove), '?'));
                $pdo->prepare("DELETE FROM boarding_house_photos WHERE house_id = ? AND id IN ($marks)")->execute(array_merge([$houseId], $remove));
            }
            $order = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), -1) FROM boarding_house_photos WHERE house_id = ' . $houseId)->fetchColumn();
            $ins = $pdo->prepare('INSERT INTO boarding_house_photos (house_id, file_name, width, height, sort_order) VALUES (?, ?, ?, ?, ?)');
            foreach ($saved as $s) {
                $ins->execute([$houseId, $s['file_name'], $s['width'], $s['height'], min(255, ++$order)]);
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            listing_delete_photo_files(array_column($saved, 'file_name'));
            throw $ex;
        }
        // Files of removed photos are deleted only after the database change succeeded.
        listing_delete_photo_files(array_column(array_filter($photos, static fn ($p) => in_array((int)$p['id'], $remove, true)), 'file_name'));

        if (!$listing) {
            log_event('LISTING_SUBMITTED', $user['username'], $user['id_number'], "Listing $houseId submitted for review");
            flash('success', 'Boarding house submitted. An administrator will review it before renters can see it.');
        } elseif ($status === 'pending' && $wasStatus !== 'pending') {
            log_event('LISTING_SUBMITTED', $user['username'], $user['id_number'], "Listing $houseId resubmitted for review (was $wasStatus)");
            flash('success', 'Changes saved. The listing was sent back to an administrator for review.');
        } else {
            log_event('LISTING_UPDATED', $user['username'], $user['id_number'], "Listing $houseId updated (status $status)");
            flash('success', 'Changes saved.');
        }
        redirect('/owner/listings');
    }
    // keep the remove checkboxes ticked on error
    $values['remove'] = $remove;
}

$amenSel = is_array($_POST['amenities'] ?? null) ? array_filter($_POST['amenities'], 'is_string') : listing_amenity_keys((string)$values['amenities']);
$removeSel = $values['remove'] ?? [];
$attr = static fn (string $n) => isset($errors[$n]) ? ' aria-invalid="true" aria-describedby="err-' . e($n) . '" class="is-invalid"' : '';

app_shell_start($isEdit ? 'Edit Boarding House' : 'Add Boarding House', $user, $isEdit ? 'mine' : 'add', ['scripts' => ['/js/listings.js']]);
app_page_head($isEdit ? 'Edit Boarding House' : 'Add Boarding House',
    $isEdit ? 'Update your listing. Fields marked * are required.' : 'New listings are reviewed by an administrator before renters can see them. Fields marked * are required.');
?>
    <?php if ($listing && $listing['status'] === 'rejected'): ?>
      <div class="lp-reason"><?= app_icon('alert') ?><div><b>This listing was rejected</b><p><?= e($listing['rejection_reason']) ?></p><small>Fix the problem and save to resubmit it for review.</small></div></div>
    <?php elseif ($listing && in_array($listing['status'], ['approved', 'unavailable'], true)): ?>
      <div class="lp-info"><?= app_icon('alert') ?><p>This listing is live. Changing anything other than <b>Available rooms</b> sends it back to an administrator for review, and it is hidden from renters until it is approved again.</p></div>
    <?php endif; ?>
    <?php if ($errors): ?>
      <div class="alert alert-error" role="alert">Please fix the <?= e(count($errors)) ?> highlighted field<?= count($errors) === 1 ? '' : 's' ?> below.</div>
    <?php endif; ?>

    <form class="lp-form" method="post" enctype="multipart/form-data" action="<?= e($isEdit ? '/owner/listings/edit?id=' . (int)$listing['id'] : '/owner/listings/new') ?>" novalidate data-max-photos="<?= LISTING_MAX_PHOTOS ?>" data-max-bytes="<?= LISTING_PHOTO_MAX_BYTES ?>">
      <?= csrf_field() ?>
      <section class="lp-panel">
        <h2 class="lp-h lp-h-first">Basic information</h2>
        <div class="lp-form-grid">
          <div class="field lp-span-2"><?= field_label('name', 'Boarding House Name', true) ?><input id="name" name="name" maxlength="80" value="<?= e($values['name']) ?>"<?= $attr('name') ?>><?= app_field_error('name', $errors) ?></div>
          <div class="field lp-span-2"><?= field_label('address', 'Complete Address', true) ?><input id="address" name="address" maxlength="200" placeholder="Street, Barangay, Cabadbaran City, Agusan del Norte" value="<?= e($values['address']) ?>"<?= $attr('address') ?>><?= app_field_error('address', $errors) ?></div>
          <div class="field lp-span-2"><?= field_label('description', 'Short Description', true) ?><textarea id="description" name="description" rows="3" maxlength="500"<?= $attr('description') ?>><?= e($values['description']) ?></textarea><p class="hint">20 to 500 characters. What makes this place a good home?</p><?= app_field_error('description', $errors) ?></div>
        </div>
      </section>

      <section class="lp-panel">
        <h2 class="lp-h lp-h-first">Price and rooms</h2>
        <div class="lp-form-grid lp-form-grid-3">
          <div class="field"><?= field_label('monthly_price', 'Monthly Rental Price (₱)', true) ?><input id="monthly_price" name="monthly_price" type="number" inputmode="numeric" min="<?= LISTING_PRICE_MIN ?>" max="<?= LISTING_PRICE_MAX ?>" step="1" value="<?= e($values['monthly_price']) ?>"<?= $attr('monthly_price') ?>><?= app_field_error('monthly_price', $errors) ?></div>
          <div class="field"><?= field_label('total_rooms', 'Number of Rooms', true) ?><input id="total_rooms" name="total_rooms" type="number" inputmode="numeric" min="1" max="<?= LISTING_ROOMS_MAX ?>" value="<?= e($values['total_rooms']) ?>"<?= $attr('total_rooms') ?>><?= app_field_error('total_rooms', $errors) ?></div>
          <div class="field"><?= field_label('available_rooms', 'Available Rooms', true) ?><input id="available_rooms" name="available_rooms" type="number" inputmode="numeric" min="0" max="<?= LISTING_ROOMS_MAX ?>" value="<?= e($values['available_rooms']) ?>"<?= $attr('available_rooms') ?>><?= app_field_error('available_rooms', $errors) ?></div>
        </div>
      </section>

      <section class="lp-panel">
        <fieldset class="lp-fieldset"<?= isset($errors['amenities']) ? ' aria-describedby="err-amenities"' : '' ?>>
          <legend class="lp-h lp-h-first">Amenities<span class="req" aria-hidden="true">*</span></legend>
          <div class="lp-amen-pick">
            <?php foreach (LISTING_AMENITIES as $k => $label): ?>
              <label class="lp-check-card"><input type="checkbox" name="amenities[]" value="<?= e($k) ?>"<?= in_array($k, $amenSel, true) ? ' checked' : '' ?>><span><?= e($label) ?></span></label>
            <?php endforeach; ?>
          </div>
          <?= app_field_error('amenities', $errors) ?>
        </fieldset>
        <div class="field"><?= field_label('house_rules', 'House Rules', true) ?><textarea id="house_rules" name="house_rules" rows="4" maxlength="1000" placeholder="e.g. Curfew 10 PM. No smoking inside. Visitors until 8 PM."<?= $attr('house_rules') ?>><?= e($values['house_rules']) ?></textarea><?= app_field_error('house_rules', $errors) ?></div>
      </section>

      <section class="lp-panel">
        <h2 class="lp-h lp-h-first">Contact information</h2>
        <p class="lp-small">Shown on the listing to signed-in renters only.</p>
        <div class="lp-form-grid">
          <div class="field"><?= field_label('contact_phone', 'Contact Number', true) ?><input id="contact_phone" name="contact_phone" inputmode="numeric" maxlength="13" placeholder="09XXXXXXXXX" value="<?= e($values['contact_phone']) ?>"<?= $attr('contact_phone') ?>><?= app_field_error('contact_phone', $errors) ?></div>
          <div class="field"><?= field_label('contact_email', 'Contact Email', false) ?><input id="contact_email" name="contact_email" type="email" maxlength="100" value="<?= e((string)$values['contact_email']) ?>"<?= $attr('contact_email') ?>><?= app_field_error('contact_email', $errors) ?></div>
        </div>
      </section>

      <section class="lp-panel">
        <h2 class="lp-h lp-h-first">Boarding House Photos<span class="req" aria-hidden="true">*</span></h2>
        <p class="lp-small">JPG, PNG or WebP, up to <?= LISTING_PHOTO_MAX_BYTES / 1024 / 1024 ?> MB each, at most <?= LISTING_MAX_PHOTOS ?> photos. The first photo is the cover.</p>
        <?php if ($photos): ?>
          <ul class="lp-photo-edit">
            <?php foreach ($photos as $i => $p): ?>
              <li>
                <img src="/photo?id=<?= e($p['id']) ?>" alt="Photo <?= e($i + 1) ?>" width="160" height="110" loading="lazy">
                <label class="lp-remove"><input type="checkbox" name="remove_photos[]" value="<?= e($p['id']) ?>"<?= in_array((int)$p['id'], $removeSel, true) ? ' checked' : '' ?>><span>Remove</span></label>
                <?php if ($i === 0): ?><span class="lp-cover-tag">Cover</span><?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <label class="lp-drop" for="photos">
          <?= app_icon('image') ?>
          <b>Choose photos to upload</b>
          <small id="photo-picked">No new photos chosen</small>
          <input id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple<?= isset($errors['photos']) ? ' aria-invalid="true" aria-describedby="err-photos"' : '' ?>>
        </label>
        <?= app_field_error('photos', $errors) ?>
        <p class="field-error" id="photo-client-error" hidden></p>
      </section>

      <div class="lp-form-actions">
        <a class="btn btn-ghost" href="/owner/listings">Cancel</a>
        <button class="btn btn-primary" type="submit"><?= app_icon('check') ?><?= !$listing ? 'Submit for review' : ($listing['status'] === 'rejected' ? 'Save and resubmit' : 'Save changes') ?></button>
      </div>
    </form>
<?php
app_shell_end();
