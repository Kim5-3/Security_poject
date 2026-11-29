<?php
declare(strict_types=1);

/*
 * POST /owner/listings/delete        - delete own listing (+ its photo files)
 * POST /owner/listings/availability  - approved <-> unavailable (hide / show)
 * OWNER ONLY, POST only (CSRF checked by the router). Every statement has
 * "AND owner_id = <session user>", so another owner's id does nothing.
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/owner/listings');
}
$user = require_role('owner');
$pdo = db();
$id = preg_match('/^\d{1,9}$/', post('id')) ? (int)post('id') : 0;
$stmt = $pdo->prepare('SELECT id, name, status FROM boarding_houses WHERE id = ? AND owner_id = ?');
$stmt->execute([$id, $user['id_number']]);
$l = $stmt->fetch();
if (!$l) {
    log_event('LISTING_ACCESS_DENIED', $user['username'], $user['id_number'], 'Tried ' . request_path() . " on listing $id");
    render_error_page(404, 'Page Not Found', 'The page you are looking for does not exist.');
    exit;
}

if (request_path() === '/owner/listings/delete') {
    $files = array_column(listing_photos($id), 'file_name');
    $pdo->prepare('DELETE FROM boarding_houses WHERE id = ? AND owner_id = ?')->execute([$id, $user['id_number']]);   // photos: ON DELETE CASCADE
    listing_delete_photo_files($files);
    log_event('LISTING_DELETED', $user['username'], $user['id_number'], "Listing $id deleted by its owner");
    flash('success', 'Boarding house deleted.');
    redirect('/owner/listings');
}

// availability: only between approved and unavailable (an owner can never approve a listing)
$to = post('to');
$allowed = ['approved' => 'unavailable', 'unavailable' => 'approved'];
if (($allowed[$l['status']] ?? null) !== $to) {
    flash('error', 'That change is not possible for this listing.');
    redirect('/owner/listings');
}
$pdo->prepare('UPDATE boarding_houses SET status = ?, updated_at = ? WHERE id = ? AND owner_id = ? AND status = ?')
    ->execute([$to, now_sql(), $id, $user['id_number'], $l['status']]);
log_event('LISTING_AVAILABILITY_CHANGED', $user['username'], $user['id_number'], "Listing $id: {$l['status']} -> $to");
flash('success', $to === 'unavailable' ? 'Listing hidden from renters.' : 'Listing is visible to renters again.');
redirect('/owner/listings');
