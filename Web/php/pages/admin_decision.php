<?php
declare(strict_types=1);

/*
 * POST /admin/listings/decision - Approve or Reject a PENDING listing.
 * ADMIN ONLY (role read from the database, never from the form).
 * The UPDATE includes "AND status = 'pending'", so a listing can only be
 * decided once, and a double click cannot approve it twice.
 *   approve: status approved, approved_by/at + reviewed_by/at recorded
 *   reject:  a reason of 10-500 characters is REQUIRED; status rejected,
 *            reason saved for the owner, reviewed_by/at recorded
 * Each decision is written to the append-only activity_log.
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/approvals');
}
$admin = require_admin();
$id = preg_match('/^\d{1,9}$/', post('id')) ? (int)post('id') : 0;
$decision = post('decision');
$return = post('return') === 'view' ? '/listings/view?id=' . $id : '/admin/approvals';

$stmt = db()->prepare('SELECT id, name, status FROM boarding_houses WHERE id = ?');
$stmt->execute([$id]);
$l = $stmt->fetch();
if (!$l || !in_array($decision, ['approve', 'reject'], true)) {
    flash('error', 'That listing or decision is not valid.');
    redirect('/admin/approvals');
}
if ($l['status'] !== 'pending') {
    flash('error', '“' . $l['name'] . '” is no longer waiting for review.');
    redirect($return);
}

$now = now_sql();
if ($decision === 'approve') {
    $upd = db()->prepare(
        "UPDATE boarding_houses SET status = 'approved', approved_by = ?, approved_at = ?, reviewed_by = ?, reviewed_at = ?
         WHERE id = ? AND status = 'pending'"
    );
    $upd->execute([$admin['id_number'], $now, $admin['id_number'], $now, $id]);
    if ($upd->rowCount() === 1) {
        log_event('LISTING_APPROVED', $admin['username'], $admin['id_number'], "Listing $id approved");
        flash('success', '“' . $l['name'] . '” is approved and now visible to renters.');
    }
    redirect('/admin/approvals');
}

$reason = preg_replace('/\s+/', ' ', post('reason'));
if (mb_strlen($reason) < 10 || mb_strlen($reason) > 500) {
    $msg = $reason === '' ? 'A reason for rejection is required.' : 'The reason for rejection must be 10 to 500 characters.';
    $_SESSION['decision_errors'] = ['reason' => $msg];
    flash('error', $msg);
    redirect('/listings/view?id=' . $id . '#review');
}
$upd = db()->prepare(
    "UPDATE boarding_houses SET status = 'rejected', rejection_reason = ?, reviewed_by = ?, reviewed_at = ?
     WHERE id = ? AND status = 'pending'"
);
$upd->execute([$reason, $admin['id_number'], $now, $id]);
if ($upd->rowCount() === 1) {
    log_event('LISTING_REJECTED', $admin['username'], $admin['id_number'], "Listing $id rejected: " . mb_substr($reason, 0, 300));
    flash('success', '“' . $l['name'] . '” was rejected. The owner can see your reason and resubmit.');
}
redirect('/admin/approvals');
