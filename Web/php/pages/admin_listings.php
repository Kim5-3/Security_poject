<?php
declare(strict_types=1);

/* /admin/listings - All Boarding Houses with a status filter and search. ADMIN ONLY, read-only. */

$admin = require_admin();
$status = is_string($_GET['status'] ?? null) && isset(LISTING_STATUS_LABELS[$_GET['status']]) ? $_GET['status'] : '';
$q = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 80);
$where = [];
$params = [];
if ($status !== '') {
    $where[] = 'b.status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = "(b.name LIKE ? OR b.address LIKE ? OR u.username LIKE ? OR CONCAT(u.first_name, ' ', u.family_name) LIKE ?)";
    array_push($params, $like, $like, $like, $like);
}
$stmt = db()->prepare(
    'SELECT b.*, u.first_name, u.family_name FROM boarding_houses b JOIN users u ON u.id_number = b.owner_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY b.updated_at DESC, b.id DESC LIMIT 200'
);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$counts = array_column(db()->query('SELECT status, COUNT(*) AS n FROM boarding_houses GROUP BY status')->fetchAll(), 'n', 'status');
$covers = listing_covers(array_column($rows, 'id'));
$tab = static function (string $s, string $label, int $n) use ($status, $q): string {
    $query = http_build_query(array_filter(['status' => $s, 'q' => $q]));
    return '<a href="/admin/listings' . ($query ? '?' . e($query) : '') . '"' . ($status === $s ? ' class="is-active" aria-current="page"' : '') . '>'
        . e($label) . ' <span>' . e($n) . '</span></a>';
};

app_shell_start('All Boarding Houses', $admin, 'listings', ['badges' => ['approvals' => (int)($counts['pending'] ?? 0)]]);
app_page_head('All Boarding Houses', 'Every listing submitted to BoardMap.');
?>
    <nav class="lp-tabs" aria-label="Filter by status">
      <?= $tab('', 'All', (int)array_sum($counts)) ?>
      <?php foreach (LISTING_STATUS_LABELS as $s => $label): ?><?= $tab($s, $label, (int)($counts[$s] ?? 0)) ?><?php endforeach; ?>
    </nav>
    <form class="lp-inline-search" method="get" action="/admin/listings" role="search">
      <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
      <label class="sr-only" for="al-q">Search listings</label>
      <input id="al-q" type="search" name="q" maxlength="80" value="<?= e($q) ?>" placeholder="Search by name, location or owner">
      <button class="btn btn-primary" type="submit"><?= app_icon('search') ?>Search</button>
    </form>

    <section class="lp-panel lp-panel-flush">
      <div class="lp-table-wrap">
        <table class="lp-table">
          <thead><tr><th>Boarding house</th><th>Owner</th><th class="num">Price</th><th>Rooms</th><th>Status</th><th>Updated</th><th><span class="sr-only">Actions</span></th></tr></thead>
          <tbody>
            <?php if (!$rows): ?><tr><td colspan="7" class="lp-muted-center">No boarding houses match.</td></tr><?php endif; ?>
            <?php foreach ($rows as $l): ?>
              <tr>
                <td data-label="Boarding house"><div class="lp-cell-house"><?= listing_cover_html($covers[(int)$l['id']] ?? null, $l['name'], 'lp-thumb') ?><div><b><?= e($l['name']) ?></b><small><?= e($l['address']) ?></small></div></div></td>
                <td data-label="Owner"><?= e($l['first_name'] . ' ' . $l['family_name']) ?></td>
                <td data-label="Price" class="num"><?= e(peso($l['monthly_price'])) ?></td>
                <td data-label="Rooms"><?= e($l['available_rooms']) ?> / <?= e($l['total_rooms']) ?></td>
                <td data-label="Status"><?= listing_status_badge($l['status']) ?></td>
                <td data-label="Updated" class="nowrap"><?= e(date('M j, Y', strtotime($l['updated_at']))) ?></td>
                <td><a class="btn btn-ghost btn-sm" href="/listings/view?id=<?= e($l['id']) ?>"><?= $l['status'] === 'pending' ? 'Review' : 'View' ?></a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
<?php
app_shell_end();
