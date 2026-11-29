<?php
declare(strict_types=1);

/*
 * listings.php - boarding house listings, approval and photos.
 *
 * ROLES (never taken from a form; always from the users row of the
 * signed-in session):
 *   admin  - users.role = 'admin' (created only by scripts/create_admin.php)
 *   owner  - account_type 'Boarding House Owner'
 *   renter - account_type 'Renter'
 *
 * WHO SEES WHAT
 *   approved listing        - every signed-in user
 *   pending / rejected /
 *   unavailable listing     - its owner and administrators only
 *   edit / delete           - its owner only (owner_id = session user)
 *   approve / reject        - administrators only, pending listings only
 *
 * PHOTOS (secure upload)
 *   - at most LISTING_MAX_PHOTOS per listing, each at most LISTING_PHOTO_MAX_BYTES
 *   - the type is decided from the file CONTENT (finfo + getimagesize),
 *     never from the name or the browser's Content-Type
 *   - JPEG, PNG or WebP only; dimensions limited (no decompression bombs)
 *   - the image is decoded and RE-ENCODED by GD into a new JPEG, so
 *     metadata, scripts or polyglot payloads in the original are dropped
 *   - saved under a random name in storage/uploads/listings (outside the
 *     web root) and served only through /photo, which applies the
 *     visibility rules above
 */

const LISTING_MAX_PHOTOS = 6;
const LISTING_PHOTO_MAX_BYTES = 5 * 1024 * 1024;
const LISTING_PHOTO_MAX_SIDE = 6000;      // refuse anything larger (memory safety)
const LISTING_PHOTO_OUT_SIDE = 1600;      // stored copies are resized to fit this
const LISTING_PRICE_MIN = 500;
const LISTING_PRICE_MAX = 50000;
const LISTING_ROOMS_MAX = 200;
const LISTING_PAGE_SIZE = 12;

const LISTING_AMENITIES = [
    'wifi' => 'Wi-Fi',
    'water' => 'Water included',
    'electricity' => 'Electricity included',
    'own_cr' => 'Private comfort room',
    'shared_cr' => 'Shared comfort room',
    'kitchen' => 'Kitchen access',
    'laundry' => 'Laundry area',
    'aircon' => 'Air-conditioning',
    'furnished' => 'Bed and cabinet',
    'study' => 'Study area',
    'parking' => 'Parking',
    'cctv' => 'CCTV and gate',
];

const LISTING_STATUS_LABELS = [
    'pending' => 'Pending review',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
    'unavailable' => 'Unavailable',
];

function listing_upload_dir(): string
{
    // The automated tests (BMS_ENV=test) use their own folder, so a test run
    // can never touch the photos of the real site.
    $dir = STORAGE_DIR . (getenv('BMS_ENV') === 'test' ? '/uploads-test/listings' : '/uploads/listings');
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    return $dir;
}

// ---- Roles ---------------------------------------------------------------

function user_role(array $user): string
{
    if ($user['role'] === 'admin') {
        return 'admin';
    }
    return $user['account_type'] === 'Boarding House Owner' ? 'owner' : 'renter';
}

/**
 * Opens a page for one role only. Wrong role: 403 "Access denied" and the
 * attempt is logged. Not signed in: sent to Log-in.
 */
function require_role(string $role): array
{
    $user = require_login();
    if (user_role($user) !== $role) {
        log_event('ROLE_ACCESS_DENIED', $user['username'], $user['id_number'], 'Needed ' . $role . ', path: ' . request_path());
        render_error_page(403, 'Access denied', 'This page is not available for your account type.');
        exit;
    }
    return $user;
}

// ---- Reading -------------------------------------------------------------

/** One listing with owner name and photos, or null. No permission check. */
function listing_find(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT b.*, u.first_name AS owner_first, u.family_name AS owner_last, u.username AS owner_username
         FROM boarding_houses b JOIN users u ON u.id_number = b.owner_id WHERE b.id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['photos'] = listing_photos($id);
    return $row;
}

function listing_photos(int $houseId): array
{
    $stmt = db()->prepare('SELECT id, file_name, width, height, sort_order FROM boarding_house_photos WHERE house_id = ? ORDER BY sort_order, id');
    $stmt->execute([$houseId]);
    return $stmt->fetchAll();
}

/** Visibility rule used by the details page AND the photo route. */
function listing_can_view(array $listing, array $user): bool
{
    return $listing['status'] === 'approved'
        || $listing['owner_id'] === $user['id_number']
        || user_role($user) === 'admin';
}

/** First photo id for each listing id (for cards). */
function listing_covers(array $ids): array
{
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "SELECT p.house_id, p.id FROM boarding_house_photos p
         JOIN (SELECT house_id, MIN(sort_order) AS s FROM boarding_house_photos WHERE house_id IN ($marks) GROUP BY house_id) f
           ON f.house_id = p.house_id AND f.s = p.sort_order
         ORDER BY p.id"
    );
    $stmt->execute($ids);
    $out = [];
    foreach ($stmt->fetchAll() as $r) {
        $out[(int)$r['house_id']] ??= (int)$r['id'];
    }
    return $out;
}

/** Cleans the browse filters from the query string. */
function listing_filters(array $q): array
{
    $text = static fn ($k, $max) => mb_substr(trim(is_string($q[$k] ?? null) ? $q[$k] : ''), 0, $max);
    $int = static function ($k) use ($q): ?int {
        $v = is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        return preg_match('/^\d{1,6}$/', $v) ? (int)$v : null;
    };
    $sort = is_string($q['sort'] ?? null) && in_array($q['sort'], ['newest', 'price_asc', 'price_desc'], true) ? $q['sort'] : 'newest';
    $page = $int('page') ?? 1;
    return [
        'q' => $text('q', 80),
        'location' => $text('location', 80),
        'min' => $int('min'),
        'max' => $int('max'),
        'available' => ($q['available'] ?? '') === '1',
        'sort' => $sort,
        'page' => max(1, min(500, $page)),
    ];
}

/** Approved listings matching the filters. Returns [rows, total]. */
function listing_search(array $f, ?int $limit = null): array
{
    $where = ["b.status = 'approved'"];
    $params = [];
    $like = static fn (string $s) => '%' . addcslashes($s, '%_\\') . '%';
    if ($f['q'] !== '') { $where[] = 'b.name LIKE ?'; $params[] = $like($f['q']); }
    if ($f['location'] !== '') { $where[] = 'b.address LIKE ?'; $params[] = $like($f['location']); }
    if ($f['min'] !== null) { $where[] = 'b.monthly_price >= ?'; $params[] = $f['min']; }
    if ($f['max'] !== null) { $where[] = 'b.monthly_price <= ?'; $params[] = $f['max']; }
    if ($f['available']) { $where[] = 'b.available_rooms > 0'; }
    $order = ['newest' => 'b.approved_at DESC, b.id DESC', 'price_asc' => 'b.monthly_price ASC, b.id DESC', 'price_desc' => 'b.monthly_price DESC, b.id DESC'][$f['sort']];
    $sqlWhere = implode(' AND ', $where);

    $stmt = db()->prepare("SELECT COUNT(*) FROM boarding_houses b WHERE $sqlWhere");
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    $limit ??= LISTING_PAGE_SIZE;
    $offset = $limit * ($f['page'] - 1);
    $stmt = db()->prepare("SELECT b.* FROM boarding_houses b WHERE $sqlWhere ORDER BY $order LIMIT $limit OFFSET $offset");
    $stmt->execute($params);
    return [$stmt->fetchAll(), $total];
}

function listing_amenity_keys(string $stored): array
{
    return array_values(array_filter(explode(',', $stored), static fn ($k) => isset(LISTING_AMENITIES[$k])));
}

function peso(int|string $amount): string
{
    return '₱' . number_format((int)$amount);
}

// ---- Validation ------------------------------------------------------------

/**
 * Validates the listing form. Returns [clean, errors].
 * Every message names the exact problem (handout 4.10).
 */
function listing_validate(array $in): array
{
    $v = static fn ($k) => is_string($in[$k] ?? null) ? trim(str_replace("\r\n", "\n", $in[$k])) : '';
    $e = [];
    $c = [];

    $c['name'] = preg_replace('/\s+/', ' ', $v('name'));
    if ($c['name'] === '') {
        $e['name'] = 'Boarding house name is required.';
    } elseif (mb_strlen($c['name']) < 3 || mb_strlen($c['name']) > 80) {
        $e['name'] = 'Boarding house name must be 3 to 80 characters.';
    } elseif (!preg_match("/^[\\p{L}\\p{N} .,'&()#-]+$/u", $c['name'])) {
        $e['name'] = 'Boarding house name may only use letters, numbers, spaces and . , \' & ( ) # -';
    }

    $c['address'] = preg_replace('/\s+/', ' ', $v('address'));
    if ($c['address'] === '') {
        $e['address'] = 'Complete address is required.';
    } elseif (mb_strlen($c['address']) < 10 || mb_strlen($c['address']) > 200) {
        $e['address'] = 'Complete address must be 10 to 200 characters (street, barangay, city).';
    } elseif (!preg_match("/^[\\p{L}\\p{N} .,'#\\/()-]+$/u", $c['address'])) {
        $e['address'] = 'Complete address may only use letters, numbers, spaces and . , \' # / ( ) -';
    }

    $price = $v('monthly_price');
    if ($price === '') {
        $e['monthly_price'] = 'Monthly rental price is required.';
    } elseif (!preg_match('/^\d{1,6}$/', $price) || (int)$price < LISTING_PRICE_MIN || (int)$price > LISTING_PRICE_MAX) {
        $e['monthly_price'] = 'Monthly rental price must be a whole number from ' . LISTING_PRICE_MIN . ' to ' . number_format(LISTING_PRICE_MAX) . ' pesos.';
    }
    $c['monthly_price'] = (int)$price;

    $c['description'] = $v('description');
    if ($c['description'] === '') {
        $e['description'] = 'Short description is required.';
    } elseif (mb_strlen($c['description']) < 20 || mb_strlen($c['description']) > 500) {
        $e['description'] = 'Short description must be 20 to 500 characters.';
    }

    $total = $v('total_rooms');
    if ($total === '') {
        $e['total_rooms'] = 'Number of rooms is required.';
    } elseif (!preg_match('/^\d{1,3}$/', $total) || (int)$total < 1 || (int)$total > LISTING_ROOMS_MAX) {
        $e['total_rooms'] = 'Number of rooms must be a whole number from 1 to ' . LISTING_ROOMS_MAX . '.';
    }
    $c['total_rooms'] = (int)$total;

    $avail = $v('available_rooms');
    if ($avail === '') {
        $e['available_rooms'] = 'Available rooms is required (enter 0 if full).';
    } elseif (!preg_match('/^\d{1,3}$/', $avail)) {
        $e['available_rooms'] = 'Available rooms must be a whole number.';
    } elseif (!isset($e['total_rooms']) && (int)$avail > $c['total_rooms']) {
        $e['available_rooms'] = 'Available rooms cannot be more than the number of rooms.';
    }
    $c['available_rooms'] = (int)$avail;

    $amen = $in['amenities'] ?? [];
    $amen = is_array($amen) ? array_values(array_unique(array_filter($amen, 'is_string'))) : [];
    $bad = array_diff($amen, array_keys(LISTING_AMENITIES));
    if ($bad) {
        $e['amenities'] = 'Please choose amenities from the list only.';
    } elseif (!$amen) {
        $e['amenities'] = 'Choose at least one amenity.';
    }
    $c['amenities'] = implode(',', array_intersect(array_keys(LISTING_AMENITIES), $amen));

    $c['house_rules'] = $v('house_rules');
    if ($c['house_rules'] === '') {
        $e['house_rules'] = 'House rules are required.';
    } elseif (mb_strlen($c['house_rules']) < 10 || mb_strlen($c['house_rules']) > 1000) {
        $e['house_rules'] = 'House rules must be 10 to 1000 characters.';
    }

    $c['contact_phone'] = preg_replace('/[\s-]/', '', $v('contact_phone'));
    if ($c['contact_phone'] === '') {
        $e['contact_phone'] = 'Contact number is required.';
    } elseif (!preg_match('/^09\d{9}$/', $c['contact_phone'])) {
        $e['contact_phone'] = 'Contact number must be 11 digits and start with 09.';
    }

    $c['contact_email'] = $v('contact_email');
    if ($c['contact_email'] !== '' && (mb_strlen($c['contact_email']) > 100 || !filter_var($c['contact_email'], FILTER_VALIDATE_EMAIL))) {
        $e['contact_email'] = 'Contact email must be a valid email address (for example name@example.com), or leave it empty.';
    }
    $c['contact_email'] = $c['contact_email'] === '' ? null : $c['contact_email'];

    return [$c, $e];
}

/** Fields whose change sends an approved listing back to review. Rooms count alone does not. */
const LISTING_REVIEW_FIELDS = ['name', 'address', 'monthly_price', 'description', 'total_rooms', 'amenities', 'house_rules', 'contact_phone', 'contact_email'];

// ---- Photos ------------------------------------------------------------------

/** Normalises $_FILES['photos'] (multiple) into a list of single files, skipping empty slots. */
function uploaded_files(string $field): array
{
    $f = $_FILES[$field] ?? null;
    if (!is_array($f) || !isset($f['name'])) {
        return [];
    }
    $out = [];
    $names = (array)$f['name'];
    foreach (array_keys($names) as $i) {
        $err = (int)((array)$f['error'])[$i];
        if ($err === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $out[] = ['name' => (string)$names[$i], 'tmp' => (string)((array)$f['tmp_name'])[$i], 'size' => (int)((array)$f['size'])[$i], 'error' => $err];
    }
    return $out;
}

/**
 * Checks and re-encodes uploaded photos. Nothing is written to the
 * database here. Returns [saved files, error message|null]; on error any
 * file already written is deleted again.
 */
function listing_process_photos(array $files, int $alreadyStored): array
{
    if (!$files) {
        return [[], null];
    }
    if ($alreadyStored + count($files) > LISTING_MAX_PHOTOS) {
        return [[], 'A boarding house can have at most ' . LISTING_MAX_PHOTOS . ' photos. Remove some first.'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $saved = [];
    $fail = static function (string $msg) use (&$saved): array {
        foreach ($saved as $s) {
            @unlink(listing_upload_dir() . '/' . $s['file_name']);
        }
        return [[], $msg];
    };
    foreach ($files as $f) {
        $label = '"' . mb_strimwidth(basename($f['name']), 0, 40, '…') . '"';
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > LISTING_PHOTO_MAX_BYTES) {
            return $fail("Photo $label is larger than " . (LISTING_PHOTO_MAX_BYTES / 1024 / 1024) . ' MB.');
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp'])) {
            return $fail("Photo $label could not be uploaded. Please try again.");
        }
        $mime = $finfo->file($f['tmp']);
        $info = @getimagesize($f['tmp']);
        $types = ['image/jpeg' => IMAGETYPE_JPEG, 'image/png' => IMAGETYPE_PNG, 'image/webp' => IMAGETYPE_WEBP];
        if (!isset($types[$mime]) || !$info || $info[2] !== $types[$mime]) {
            return $fail("Photo $label is not a JPG, PNG or WebP image.");
        }
        [$w, $h] = $info;
        if ($w < 200 || $h < 150 || $w > LISTING_PHOTO_MAX_SIDE || $h > LISTING_PHOTO_MAX_SIDE) {
            return $fail("Photo $label must be between 200 x 150 and " . LISTING_PHOTO_MAX_SIDE . ' x ' . LISTING_PHOTO_MAX_SIDE . ' pixels.');
        }
        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($f['tmp']),
            'image/png' => @imagecreatefrompng($f['tmp']),
            'image/webp' => @imagecreatefromwebp($f['tmp']),
        };
        if (!$src) {
            return $fail("Photo $label is damaged and could not be read.");
        }
        // Re-encode: new canvas, white background (for transparent PNGs), resized to fit.
        $scale = min(1, LISTING_PHOTO_OUT_SIDE / max($w, $h));
        $nw = max(1, (int)round($w * $scale));
        $nh = max(1, (int)round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($src);
        $name = bin2hex(random_bytes(16)) . '.jpg';
        $ok = imagejpeg($dst, listing_upload_dir() . '/' . $name, 85);
        imagedestroy($dst);
        if (!$ok) {
            return $fail("Photo $label could not be saved. Please try again.");
        }
        $saved[] = ['file_name' => $name, 'width' => $nw, 'height' => $nh];
    }
    return [$saved, null];
}

function listing_delete_photo_files(array $fileNames): void
{
    foreach ($fileNames as $n) {
        if (preg_match('/^[a-f0-9]{32}\.jpg$/', $n)) {
            @unlink(listing_upload_dir() . '/' . $n);
        }
    }
}

// ---- Small view helpers -------------------------------------------------------

function listing_status_badge(string $status): string
{
    return '<span class="lp-status lp-status-' . e($status) . '">' . e(LISTING_STATUS_LABELS[$status] ?? $status) . '</span>';
}

function listing_rooms_badge(array $l): string
{
    $a = (int)$l['available_rooms'];
    return $a > 0
        ? '<span class="lp-rooms is-open">' . e($a) . ' of ' . e($l['total_rooms']) . ' rooms available</span>'
        : '<span class="lp-rooms is-full">Fully occupied</span>';
}

/** Cover image or a neutral placeholder. */
function listing_cover_html(?int $photoId, string $alt, string $class = 'lp-cover'): string
{
    if ($photoId) {
        return '<img class="' . e($class) . '" src="/photo?id=' . e($photoId) . '" alt="' . e($alt) . '" loading="lazy" width="640" height="420">';
    }
    return '<span class="' . e($class) . ' lp-cover-empty" role="img" aria-label="No photo yet">' . app_icon('home') . '<small>No photo yet</small></span>';
}

/** A listing card for the renter marketplace (approved listings only). */
function listing_card(array $l, ?int $coverId): string
{
    $keys = listing_amenity_keys($l['amenities']);
    $chips = '';
    foreach (array_slice($keys, 0, 3) as $k) {
        $chips .= '<li>' . e(LISTING_AMENITIES[$k]) . '</li>';
    }
    if (count($keys) > 3) {
        $chips .= '<li class="lp-more">+' . e(count($keys) - 3) . ' more</li>';
    }
    $url = '/listings/view?id=' . (int)$l['id'];
    return '<article class="lp-card">'
        . '<a class="lp-card-media" href="' . e($url) . '" tabindex="-1" aria-hidden="true">' . listing_cover_html($coverId, $l['name'])
        . '<span class="lp-price">' . e(peso($l['monthly_price'])) . '<small>/month</small></span></a>'
        . '<div class="lp-card-body">'
        . '<h3><a href="' . e($url) . '">' . e($l['name']) . '</a></h3>'
        . '<p class="lp-loc">' . app_icon('pin') . '<span>' . e($l['address']) . '</span></p>'
        . listing_rooms_badge($l)
        . '<p class="lp-desc">' . e($l['description']) . '</p>'
        . '<ul class="lp-chips" aria-label="Amenities">' . $chips . '</ul>'
        . '<a class="btn btn-accent lp-card-btn" href="' . e($url) . '">View Details' . app_icon('arrow') . '</a>'
        . '</div></article>';
}

/** Number of listings waiting for review (sidebar badge on admin pages). */
function admin_pending_count(): int
{
    return (int)db()->query("SELECT COUNT(*) FROM boarding_houses WHERE status = 'pending'")->fetchColumn();
}

/** Approve / Reject buttons for one pending listing (used on the approvals list). */
function admin_decision_forms(int $id, string $return): string
{
    $tok = csrf_field();
    return '<div class="lp-decide">'
        . '<form method="post" action="/admin/listings/decision">' . $tok
        . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="return" value="' . e($return) . '">'
        . '<button class="btn btn-success btn-sm" type="submit" name="decision" value="approve">' . app_icon('check') . 'Approve</button></form>'
        . '<details class="lp-reject"><summary class="btn btn-danger-ghost btn-sm">' . app_icon('x') . 'Reject</summary>'
        . '<form method="post" action="/admin/listings/decision">' . $tok
        . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="return" value="' . e($return) . '">'
        . '<label for="reason-' . $id . '">Reason for rejection<span class="req" aria-hidden="true">*</span></label>'
        . '<textarea id="reason-' . $id . '" name="reason" rows="3" maxlength="500" minlength="10" required placeholder="Tell the owner exactly what to fix"></textarea>'
        . '<button class="btn btn-danger btn-sm" type="submit" name="decision" value="reject">Reject listing</button></form></details>'
        . '</div>';
}
