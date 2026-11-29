<?php
declare(strict_types=1);

/*
 * scripts/run_listings_e2e.php - end-to-end tests for the boarding house
 * listing and approval system, run against the TEST environment over HTTP
 * like a browser (CSRF tokens, CAPTCHA, OTP, cookies, file uploads).
 *
 * Usage (server running with BMS_ENV=test on the test port):
 *   $env:BMS_ENV="test"; C:\xampp\php\php.exe scripts\run_listings_e2e.php
 * Exit code 0 = every check passed, 1 = at least one failed.
 */
require __DIR__ . '/lib/e2e_helpers.php';

// ---- Fixtures: real images generated with GD, plus hostile files ----------
$fx = $TMP . '/fixtures';
if (!is_dir($fx)) { mkdir($fx, 0777, true); }
function make_jpeg(string $path, int $w, int $h, array $rgb): void {
    $im = imagecreatetruecolor($w, $h);
    imagefill($im, 0, 0, imagecolorallocate($im, ...$rgb));
    imagefilledrectangle($im, (int)($w * .2), (int)($h * .35), (int)($w * .8), (int)($h * .9), imagecolorallocate($im, 240, 240, 235));
    imagejpeg($im, $path, 90);
    imagedestroy($im);
}
make_jpeg("$fx/house1.jpg", 1200, 800, [40, 90, 140]);
make_jpeg("$fx/house2.jpg", 900, 600, [30, 120, 110]);
$png = imagecreatetruecolor(800, 600); imagefill($png, 0, 0, imagecolorallocate($png, 200, 120, 60)); imagepng($png, "$fx/house3.png"); imagedestroy($png);
make_jpeg("$fx/tiny.jpg", 60, 40, [10, 10, 10]);
file_put_contents("$fx/shell.jpg", "<?php echo shell_exec(\$_GET['c']); ?>");
file_put_contents("$fx/evil.svg", '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
copy("$fx/house1.jpg", "$fx/polyglot.jpg");
file_put_contents("$fx/polyglot.jpg", "\n<?php system('whoami'); ?>", FILE_APPEND);
copy("$fx/house1.jpg", "$fx/big.jpg");
file_put_contents("$fx/big.jpg", str_repeat("\0", 5 * 1024 * 1024 + 10), FILE_APPEND);

function listing_fields(array $o = []): array {
    return array_merge([
        'name' => 'Villa Rosa Boarding House', 'address' => 'P-3 Rizal Street, Barangay 5, Cabadbaran City',
        'monthly_price' => '3500', 'description' => 'Quiet two-storey house five minutes from CSU Cabadbaran, ideal for students.',
        'total_rooms' => '10', 'available_rooms' => '4', 'amenities' => ['wifi', 'water', 'cctv'],
        'house_rules' => 'Curfew at 10 PM. No smoking inside. Visitors until 8 PM.',
        'contact_phone' => '09171234567', 'contact_email' => 'villarosa@example.com',
    ], $o);
}
function photos(string ...$names): array {
    global $fx; $out = [];
    $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'svg' => 'image/svg+xml'];
    foreach ($names as $i => $n) { $out["photos[$i]"] = ["$fx/$n", $mime[pathinfo($n, PATHINFO_EXTENSION)] ?? 'application/octet-stream', $n]; }
    return $out;
}
function submit_new(string $who, array $fields, array $files): array {
    $t = csrf(http('GET', '/owner/listings/new', [], $who)['b']);
    return http_multipart('/owner/listings/new', $fields + ['csrf_token' => $t], $files, $who);
}
function submit_edit(string $who, int $id, array $fields, array $files = []): array {
    $t = csrf(http('GET', '/owner/listings/edit?id=' . $id, [], $who)['b']);
    return http_multipart('/owner/listings/edit?id=' . $id, $fields + ['csrf_token' => $t], $files, $who);
}
function row(int $id): ?array { return q('SELECT * FROM boarding_houses WHERE id = ?', [$id])[0] ?? null; }
function token_for(string $who, string $page = '/account'): string { return csrf(http('GET', $page, [], $who)['b']); }
function decide(string $who, int $id, string $decision, string $reason = ''): array {
    return http('POST', '/admin/listings/decision', ['csrf_token' => token_for($who, '/admin/approvals'), 'id' => $id, 'decision' => $decision, 'reason' => $reason], $who);
}
function upload_error(array $r): string { return preg_match('~id="err-photos">(.*?)</p>~s', $r['b'], $m) ? html_entity_decode($m[1]) : ''; }

clear_throttles();
foreach (glob(STORAGE_DIR . '/ratelimit/*.json') ?: [] as $f) { @unlink($f); }
// Start from empty listing tables (TEST database only - the helper refuses any other).
root()->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['boarding_house_photos', 'boarding_houses'] as $t) { root()->exec("TRUNCATE TABLE `$t`"); }
root()->exec('SET FOREIGN_KEY_CHECKS = 1');
foreach (glob(listing_upload_dir() . '/*.jpg') ?: [] as $f) { @unlink($f); }

echo "== accounts ==\n";
$renter = signed_in_user('ren', ['account_type' => 'Renter', 'first_name' => 'Ana']);
$owner = signed_in_user('own', ['account_type' => 'Boarding House Owner', 'first_name' => 'Jose']);
$owner2 = signed_in_user('own2', ['account_type' => 'Boarding House Owner', 'first_name' => 'Liza']);
$admin = signed_in_user('adm', ['account_type' => 'Renter', 'first_name' => 'Kim']);
x("UPDATE users SET role = 'admin' WHERE username = ?", [$admin['username']]);   // TEST database only
$ownerId = q('SELECT id_number FROM users WHERE username = ?', [$owner['username']])[0]['id_number'];
$adminId = q('SELECT id_number FROM users WHERE username = ?', [$admin['username']])[0]['id_number'];
check('A1', 'renter dashboard opens (marketplace)', ($r = http('GET', '/account', [], 'ren'))['s'] === 200 && str_contains($r['b'], 'Newest boarding houses'));
check('A2', 'owner dashboard opens with the four figures', ($r = http('GET', '/account', [], 'own'))['s'] === 200 && str_contains($r['b'], 'Pending Approval') && str_contains($r['b'], 'Rejected Listings'));
check('A3', 'admin /account goes to the admin dashboard', ($r = http('GET', '/account', [], 'adm'))['s'] === 303 && $r['l'] === '/admin');
check('A4', 'admin dashboard shows the six figures', ($r = http('GET', '/admin', [], 'adm'))['s'] === 200 && str_contains($r['b'], 'Total Registered Users') && str_contains($r['b'], 'Rejected Boarding Houses'));
check('A5', 'renter sidebar has only renter pages', str_contains($r = http('GET', '/account', [], 'ren')['b'], 'Browse Boarding Houses') && !str_contains($r, 'Add Boarding House') && !str_contains($r, 'Boarding House Approvals'));
check('A6', 'My Profile opens for every role', http('GET', '/profile', [], 'ren')['s'] === 200 && http('GET', '/profile', [], 'own')['s'] === 200 && http('GET', '/profile', [], 'adm')['s'] === 200);

echo "== role restrictions ==\n";
foreach (['/owner/listings', '/owner/listings/new'] as $p) {
    check('R1', "renter refused on $p", http('GET', $p, [], 'ren')['s'] === 403);
    check('R2', "admin refused on owner page $p", http('GET', $p, [], 'adm')['s'] === 403);
}
foreach (['/admin', '/admin/approvals', '/admin/listings', '/admin/users', '/admin/dashboard'] as $p) {
    check('R3', "renter refused on $p", http('GET', $p, [], 'ren')['s'] === 403);
    check('R4', "owner refused on $p", http('GET', $p, [], 'own')['s'] === 403);
}
check('R5', 'guest sent to log-in from /listings', ($r = http('GET', '/listings'))['s'] === 303 && str_contains($r['l'], '/login'));
check('R6', 'guest sent to log-in from /owner/listings/new', http('GET', '/owner/listings/new')['s'] === 303);
check('R7', 'role denials are logged', (int)q("SELECT COUNT(*) c FROM activity_log WHERE event_type IN ('ROLE_ACCESS_DENIED','ADMIN_ACCESS_DENIED')")[0]['c'] >= 8);

echo "== owner submits ==\n";
$r = submit_new('own', listing_fields(), []);
check('S1', 'a listing without photos is refused', $r['s'] === 200 && str_contains(upload_error($r), 'at least one photo'));
$r = submit_new('own', listing_fields(['monthly_price' => '12', 'available_rooms' => '20', 'amenities' => ['hottub']]), photos('house1.jpg'));
check('S2', 'field errors name the exact mistake', str_contains($r['b'], 'from 500 to 50,000 pesos') && str_contains($r['b'], 'cannot be more than the number of rooms') && str_contains($r['b'], 'amenities from the list only'));
$before = (int)q('SELECT COUNT(*) c FROM boarding_houses')[0]['c'];
$r = submit_new('own', listing_fields(['owner_id' => $adminId, 'status' => 'approved', 'role' => 'admin']), photos('house1.jpg', 'house2.jpg', 'house3.png'));
$id = (int)(q('SELECT MAX(id) m FROM boarding_houses')[0]['m'] ?? 0);
$l = row($id);
check('S3', 'valid listing is saved', $r['s'] === 303 && (int)q('SELECT COUNT(*) c FROM boarding_houses')[0]['c'] === $before + 1);
check('S4', 'new listing starts as pending', $l && $l['status'] === 'pending');
check('S5', 'owner comes from the session, forged owner_id/status ignored', $l && $l['owner_id'] === $ownerId && $l['status'] === 'pending');
$ph = q('SELECT * FROM boarding_house_photos WHERE house_id = ?', [$id]);
check('S6', 'three photos stored', count($ph) === 3);
$allJpeg = true;
foreach ($ph as $p) { $f = listing_upload_dir() . '/' . $p['file_name']; $allJpeg = $allJpeg && is_file($f) && (new finfo(FILEINFO_MIME_TYPE))->file($f) === 'image/jpeg' && preg_match('/^[a-f0-9]{32}\.jpg$/', $p['file_name']); }
check('S7', 'every photo re-encoded to JPEG under a random name outside the web root', $allJpeg);
check('S8', 'submission is logged', (int)q("SELECT COUNT(*) c FROM activity_log WHERE event_type = 'LISTING_SUBMITTED' AND user_id = ?", [$ownerId])[0]['c'] >= 1);
check('S9', 'owner sees it in My Boarding Houses as Pending', str_contains(($r = http('GET', '/owner/listings', [], 'own'))['b'], 'Villa Rosa') && str_contains($r['b'], 'Pending review'));

echo "== hidden until approved ==\n";
$photoId = (int)$ph[0]['id'];
check('H1', 'renter cannot open a pending listing (404)', http('GET', '/listings/view?id=' . $id, [], 'ren')['s'] === 404);
check('H2', 'renter cannot load its photo (404)', http('GET', '/photo?id=' . $photoId, [], 'ren')['s'] === 404);
check('H3', 'other owner cannot open it (404)', http('GET', '/listings/view?id=' . $id, [], 'own2')['s'] === 404);
check('H4', 'guest cannot load the photo', http('GET', '/photo?id=' . $photoId)['s'] === 404);
check('H5', 'pending listing absent from Browse', !str_contains(http('GET', '/listings', [], 'ren')['b'], 'Villa Rosa'));
check('H6', 'owner can preview own pending listing', http('GET', '/listings/view?id=' . $id, [], 'own')['s'] === 200);
$pr = http('GET', '/photo?id=' . $photoId, [], 'own');
check('H7', 'owner gets the photo as image/jpeg with nosniff', $pr['s'] === 200 && str_contains($pr['h'], 'Content-Type: image/jpeg') && stripos($pr['h'], 'X-Content-Type-Options: nosniff') !== false);

echo "== admin review ==\n";
check('V1', 'pending listing appears in Approvals', str_contains(($r = http('GET', '/admin/approvals', [], 'adm'))['b'], 'Villa Rosa') && str_contains($r['b'], 'Approve') && str_contains($r['b'], 'Reject'));
check('V2', 'admin can open the details with photos and review panel', str_contains(($r = http('GET', '/listings/view?id=' . $id, [], 'adm'))['b'], 'Review this submission') && str_contains($r['b'], '/photo?id=' . $photoId));
decide('adm', $id, 'reject', '');
check('V3', 'reject without a reason is refused', row($id)['status'] === 'pending');
decide('adm', $id, 'reject', 'short');
check('V4', 'reject with a too-short reason is refused', row($id)['status'] === 'pending');
$reason = 'Please add a photo of the comfort room and the exact barangay name.';
decide('adm', $id, 'reject', $reason);
$l = row($id);
check('V5', 'reject with reason: status rejected, reason and reviewer saved', $l['status'] === 'rejected' && $l['rejection_reason'] === $reason && $l['reviewed_by'] === $adminId && $l['reviewed_at'] !== null);
check('V6', 'rejected listing not visible to renters', http('GET', '/listings/view?id=' . $id, [], 'ren')['s'] === 404 && !str_contains(http('GET', '/listings', [], 'ren')['b'], 'Villa Rosa'));
check('V7', 'owner sees the rejection reason on the dashboard', str_contains(http('GET', '/account', [], 'own')['b'], e($reason)));
check('V8', 'owner sees the reason on the edit page', str_contains(http('GET', '/owner/listings/edit?id=' . $id, [], 'own')['b'], e($reason)));
decide('adm', $id, 'approve');
check('V9', 'a rejected listing cannot be approved before it is resubmitted', row($id)['status'] === 'rejected');

echo "== resubmit and approve ==\n";
$oldSubmitted = $l['submitted_at'];
x('UPDATE boarding_houses SET submitted_at = DATE_SUB(submitted_at, INTERVAL 1 HOUR) WHERE id = ?', [$id]);
$r = submit_edit('own', $id, listing_fields(['address' => 'P-3 Rizal Street, Barangay 5 (Poblacion), Cabadbaran City']), photos('house2.jpg'));
$l = row($id);
check('E1', 'corrected listing goes back to pending', $r['s'] === 303 && $l['status'] === 'pending');
check('E2', 'resubmission updates the submission date', strtotime($l['submitted_at']) > strtotime($oldSubmitted) - 60);
check('E3', 'rejection reason is preserved for the record', $l['rejection_reason'] === $reason);
check('E4', 'new photo added (4 total)', count(q('SELECT id FROM boarding_house_photos WHERE house_id = ?', [$id])) === 4);
decide('adm', $id, 'approve');
$l = row($id);
check('E5', 'approve: status approved, approver and date recorded', $l['status'] === 'approved' && $l['approved_by'] === $adminId && $l['approved_at'] !== null);
check('E6', 'approval is logged', (int)q("SELECT COUNT(*) c FROM activity_log WHERE event_type = 'LISTING_APPROVED' AND user_id = ?", [$adminId])[0]['c'] >= 1);
check('E7', 'approved listing appears in Browse', str_contains(http('GET', '/listings', [], 'ren')['b'], 'Villa Rosa'));
$r = http('GET', '/listings/view?id=' . $id, [], 'ren');
check('E8', 'renter sees full details: price, rooms, amenities, rules, contact', $r['s'] === 200 && str_contains($r['b'], '₱3,500') && str_contains($r['b'], 'Wi-Fi') && str_contains($r['b'], 'Curfew at 10 PM') && str_contains($r['b'], '09171234567'));
check('E9', 'renter can load the photos now', http('GET', '/photo?id=' . $photoId, [], 'ren')['s'] === 200);
check('E10', 'renter does not see owner controls or review panel', !str_contains($r['b'], 'Review this submission') && !str_contains($r['b'], '/owner/listings/edit'));
decide('adm', $id, 'approve');
check('E11', 'deciding twice changes nothing', row($id)['status'] === 'approved' && row($id)['approved_at'] === $l['approved_at']);
check('E12', 'approved listing shows on the renter dashboard', str_contains(http('GET', '/account', [], 'ren')['b'], 'Villa Rosa'));

echo "== edits of a live listing ==\n";
submit_edit('own', $id, listing_fields(['address' => 'P-3 Rizal Street, Barangay 5 (Poblacion), Cabadbaran City', 'available_rooms' => '2']));
check('L1', 'changing only Available rooms keeps it approved', row($id)['status'] === 'approved' && (int)row($id)['available_rooms'] === 2);
submit_edit('own', $id, listing_fields(['address' => 'P-3 Rizal Street, Barangay 5 (Poblacion), Cabadbaran City', 'available_rooms' => '2', 'monthly_price' => '3900']));
check('L2', 'changing the price sends it back to review', row($id)['status'] === 'pending');
check('L3', 'and it disappears from Browse until approved again', !str_contains(http('GET', '/listings', [], 'ren')['b'], 'Villa Rosa'));
decide('adm', $id, 'approve');
$t = token_for('own', '/owner/listings');
http('POST', '/owner/listings/availability', ['csrf_token' => $t, 'id' => $id, 'to' => 'unavailable'], 'own');
check('L4', 'owner can mark an approved listing unavailable (hidden)', row($id)['status'] === 'unavailable' && http('GET', '/listings/view?id=' . $id, [], 'ren')['s'] === 404);
http('POST', '/owner/listings/availability', ['csrf_token' => token_for('own', '/owner/listings'), 'id' => $id, 'to' => 'approved'], 'own');
check('L5', 'and show it again without a new review', row($id)['status'] === 'approved');
$second = submit_new('own', listing_fields(['name' => 'Casa Mia Dormitory', 'monthly_price' => '2500']), photos('house2.jpg'));
$id2 = (int)q('SELECT MAX(id) m FROM boarding_houses')[0]['m'];
http('POST', '/owner/listings/availability', ['csrf_token' => token_for('own', '/owner/listings'), 'id' => $id2, 'to' => 'approved'], 'own');
check('L6', 'owner cannot approve their own pending listing via availability', row($id2)['status'] === 'pending');

echo "== other owners ==\n";
$snap = row($id);
check('O1', 'other owner cannot open the edit page (404)', http('GET', '/owner/listings/edit?id=' . $id, [], 'own2')['s'] === 404);
$t2 = token_for('own2', '/owner/listings/new');
$r = http_multipart('/owner/listings/edit?id=' . $id, listing_fields(['name' => 'Hijacked']) + ['csrf_token' => $t2], [], 'own2');
check('O2', 'other owner cannot save an edit (404, unchanged)', $r['s'] === 404 && row($id)['name'] === $snap['name']);
$r = http('POST', '/owner/listings/delete', ['csrf_token' => token_for('own2', '/owner/listings'), 'id' => $id], 'own2');
check('O3', 'other owner cannot delete it', $r['s'] === 404 && row($id) !== null);
$r = http('POST', '/owner/listings/availability', ['csrf_token' => token_for('own2', '/owner/listings'), 'id' => $id, 'to' => 'unavailable'], 'own2');
check('O4', 'other owner cannot hide it', $r['s'] === 404 && row($id)['status'] === 'approved');
check('O5', 'other owner does not see it in their list', !str_contains(http('GET', '/owner/listings', [], 'own2')['b'], 'Villa Rosa'));
check('O6', 'these attempts are logged', (int)q("SELECT COUNT(*) c FROM activity_log WHERE event_type = 'LISTING_ACCESS_DENIED'")[0]['c'] >= 4);
$r = http('POST', '/admin/listings/decision', ['csrf_token' => token_for('own'), 'id' => $id2, 'decision' => 'approve'], 'own');
check('O7', 'owner cannot call the approve action (403, still pending)', $r['s'] === 403 && row($id2)['status'] === 'pending');

echo "== malicious uploads ==\n";
$n0 = (int)q('SELECT COUNT(*) c FROM boarding_houses')[0]['c'];
$r = submit_new('own', listing_fields(['name' => 'Shell Upload Test']), photos('shell.jpg'));
check('U1', 'PHP code named .jpg is refused', str_contains(upload_error($r), 'not a JPG, PNG or WebP'));
$r = submit_new('own', listing_fields(['name' => 'Svg Upload Test']), ['photos[0]' => ["$fx/evil.svg", 'image/svg+xml', 'evil.svg']]);
check('U2', 'SVG with script is refused', str_contains(upload_error($r), 'not a JPG, PNG or WebP'));
$r = submit_new('own', listing_fields(['name' => 'Big Upload Test']), photos('big.jpg'));
check('U3', 'file over 5 MB is refused', str_contains(upload_error($r), 'larger than 5 MB'));
$r = submit_new('own', listing_fields(['name' => 'Tiny Upload Test']), photos('tiny.jpg'));
check('U4', 'image too small is refused', str_contains(upload_error($r), 'between 200 x 150'));
$r = submit_new('own', listing_fields(['name' => 'Too Many Photos']), photos('house1.jpg', 'house2.jpg', 'house1.jpg', 'house2.jpg', 'house1.jpg', 'house2.jpg', 'house1.jpg'));
check('U5', 'more than 6 photos is refused', str_contains(upload_error($r), 'at most 6 photos'));
check('U6', 'no listing was created by refused uploads', (int)q('SELECT COUNT(*) c FROM boarding_houses')[0]['c'] === $n0);
$r = submit_new('own', listing_fields(['name' => 'Polyglot Upload Test']), photos('polyglot.jpg'));
$pid = (int)q('SELECT MAX(id) m FROM boarding_houses')[0]['m'];
$pf = q('SELECT file_name FROM boarding_house_photos WHERE house_id = ?', [$pid])[0]['file_name'] ?? '';
$stored = $pf ? (string)file_get_contents(listing_upload_dir() . '/' . $pf) : '<?php';
check('U7', 'JPEG with hidden PHP is re-encoded: stored file has no PHP code', $r['s'] === 303 && $pf !== '' && !str_contains($stored, '<?php'));
check('U8', 'refused uploads are logged', (int)q("SELECT COUNT(*) c FROM activity_log WHERE event_type = 'UPLOAD_REJECTED'")[0]['c'] >= 5);
check('U9', 'uploads folder is not reachable over the web', http('GET', '/storage/uploads/listings/' . $pf, [], 'own')['s'] === 404 && http('GET', '/uploads/listings/' . $pf, [], 'own')['s'] === 404);

echo "== CSRF ==\n";
$r = http_multipart('/owner/listings/new', listing_fields(['name' => 'No Token Listing']), photos('house1.jpg'), 'own');
check('C1', 'submit without CSRF token is blocked', $r['s'] === 403 && !q("SELECT id FROM boarding_houses WHERE name = 'No Token Listing'"));
$r = http('POST', '/admin/listings/decision', ['id' => $id2, 'decision' => 'approve'], 'adm');
check('C2', 'approve without CSRF token is blocked', $r['s'] === 403 && row($id2)['status'] === 'pending');
$r = http('POST', '/owner/listings/delete', ['csrf_token' => str_repeat('a', 64), 'id' => $id], 'own');
check('C3', 'delete with a wrong token is blocked', $r['s'] === 403 && row($id) !== null);

echo "== search and filters ==\n";
decide('adm', $id2, 'approve');   // Casa Mia, 2500
$b = fn (string $qs) => http('GET', '/listings?' . $qs, [], 'ren')['b'];
check('F1', 'search by name', str_contains($b('q=casa'), 'Casa Mia') && !str_contains($b('q=casa'), 'Villa Rosa'));
check('F2', 'search by location', str_contains($b('location=Poblacion'), 'Villa Rosa') && !str_contains($b('location=Poblacion'), 'Casa Mia'));
check('F3', 'min price filter', str_contains($b('min=3000'), 'Villa Rosa') && !str_contains($b('min=3000'), 'Casa Mia'));
check('F4', 'max price filter', str_contains($b('max=3000'), 'Casa Mia') && !str_contains($b('max=3000'), 'Villa Rosa'));
x('UPDATE boarding_houses SET available_rooms = 0 WHERE id = ?', [$id2]);
check('F5', 'availability filter hides full houses', !str_contains($b('available=1'), 'Casa Mia') && str_contains($b('available=1'), 'Villa Rosa'));
check('F6', 'full house still listed without the filter, marked full', str_contains($r6 = $b(''), 'Casa Mia') && str_contains($r6, 'Fully occupied'));
$sqli = $b('q=' . urlencode("' OR 1=1 -- ") . '&location=' . urlencode('x%\' UNION SELECT password_hash FROM users -- '));
check('F7', 'SQL injection in search returns no rows and no error', str_contains($sqli, '<b>0</b> boarding houses found') && !str_contains($sqli, 'argon2') && !str_contains($sqli, 'SQLSTATE'));
check('F8', 'odd filter values are ignored safely', http('GET', '/listings?min=abc&max[]=1&sort=DROP&page=-3', [], 'ren')['s'] === 200);
check('F9', 'sort by price works', strpos($b('sort=price_asc'), 'Casa Mia') < strpos($b('sort=price_asc'), 'Villa Rosa'));

echo "== XSS ==\n";
$xssName = 'Hacker <script>alert(1)</script>';
submit_new('own', listing_fields(['name' => 'Xss House One', 'description' => 'Nice place <img src=x onerror=alert(1)> near the school and market.']), photos('house1.jpg'));
$xid = (int)q('SELECT MAX(id) m FROM boarding_houses')[0]['m'];
$r = http('GET', '/listings/view?id=' . $xid, [], 'adm');
check('X1', 'HTML typed into a listing is shown as text', !str_contains($r['b'], '<img src=x onerror') && str_contains($r['b'], '&lt;img src=x onerror'));
$r = submit_new('own', listing_fields(['name' => $xssName]), photos('house1.jpg'));
check('X2', 'script tags in the name are refused by validation', str_contains($r['b'], 'may only use letters, numbers'));

echo "== admin pages ==\n";
$r = http('GET', '/admin/users', [], 'adm');
check('M1', 'User Accounts lists users with roles', $r['s'] === 200 && str_contains($r['b'], '@' . $owner['username']) && str_contains($r['b'], 'Owner'));
check('M2', 'User Accounts never shows hashes or encrypted data', !str_contains($r['b'], '$argon2') && !preg_match('/[A-Za-z0-9+\/]{60,}={0,2}/', strip_tags($r['b'])));
check('M3', 'User Accounts search works', str_contains(http('GET', '/admin/users?q=' . urlencode($owner2['username']), [], 'adm')['b'], '@' . $owner2['username']) && !str_contains(http('GET', '/admin/users?q=' . urlencode($owner2['username']), [], 'adm')['b'], '@' . $renter['username']));
check('M4', 'User Accounts has no edit or delete actions', !preg_match('/method="post"[^>]*action="\/admin\/users/', $r['b']));
check('M5', 'All Boarding Houses filters by status', str_contains(($r = http('GET', '/admin/listings?status=approved', [], 'adm'))['b'], 'Villa Rosa') && !str_contains($r['b'], 'Xss House One'));
check('M6', 'Security Monitoring still opens for admin', http('GET', '/admin/dashboard', [], 'adm')['s'] === 200);

echo "== delete ==\n";
$files = array_column(q('SELECT file_name FROM boarding_house_photos WHERE house_id = ?', [$id]), 'file_name');
$r = http('POST', '/owner/listings/delete', ['csrf_token' => token_for('own', '/owner/listings'), 'id' => $id], 'own');
$gone = true;
foreach ($files as $f) { $gone = $gone && !is_file(listing_upload_dir() . '/' . $f); }
check('D1', 'owner deletes own listing: row and photo rows gone', $r['s'] === 303 && row($id) === null && !q('SELECT id FROM boarding_house_photos WHERE house_id = ?', [$id]));
check('D2', 'photo files removed from disk', $files && $gone);
check('D3', 'deletion is logged', (int)q("SELECT COUNT(*) c FROM activity_log WHERE event_type = 'LISTING_DELETED'")[0]['c'] >= 1);

echo "== logout ==\n";
http('POST', '/logout', ['csrf_token' => token_for('ren')], 'ren');
check('Z1', 'after logout the renter dashboard is closed', http('GET', '/account', [], 'ren')['s'] === 303 && http('GET', '/listings', [], 'ren')['s'] === 303);

clear_throttles();
$pass = count(array_filter($R, fn ($r) => $r[2])); $fail = count($R) - $pass;
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
