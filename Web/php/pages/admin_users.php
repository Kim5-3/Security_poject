<?php
declare(strict_types=1);

/*
 * /admin/users - User Accounts. ADMIN ONLY and VIEW ONLY: nothing on this
 * page changes an account. Password hashes, security answers and the
 * encrypted contact number are never selected.
 */

$admin = require_admin();
$q = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 80);
$roleF = is_string($_GET['role'] ?? null) && in_array($_GET['role'], ['renter', 'owner', 'admin'], true) ? $_GET['role'] : '';
$where = [];
$params = [];
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = "(u.username LIKE ? OR u.email LIKE ? OR CONCAT(u.first_name, ' ', u.family_name) LIKE ? OR u.id_number LIKE ?)";
    array_push($params, $like, $like, $like, $like);
}
if ($roleF === 'admin') {
    $where[] = "u.role = 'admin'";
} elseif ($roleF === 'owner') {
    $where[] = "u.role <> 'admin' AND u.account_type = 'Boarding House Owner'";
} elseif ($roleF === 'renter') {
    $where[] = "u.role <> 'admin' AND u.account_type = 'Renter'";
}
$stmt = db()->prepare(
    'SELECT u.id_number, u.first_name, u.family_name, u.username, u.email, u.role, u.account_type, u.email_verified_at, u.created_at,
            (SELECT COUNT(*) FROM boarding_houses b WHERE b.owner_id = u.id_number) AS listings,
            (SELECT MAX(l.locked_until) FROM login_state l WHERE l.username_key = LOWER(u.username)) AS locked_until
     FROM users u' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY u.created_at DESC LIMIT 300'
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

app_shell_start('User Accounts', $admin, 'users', ['badges' => ['approvals' => admin_pending_count()]]);
app_page_head('User Accounts', count($rows) . ' account' . (count($rows) === 1 ? '' : 's') . ' shown. View only.');
?>
    <form class="lp-inline-search" method="get" action="/admin/users" role="search">
      <label class="sr-only" for="u-q">Search users</label>
      <input id="u-q" type="search" name="q" maxlength="80" value="<?= e($q) ?>" placeholder="Search by name, username, email or ID">
      <label class="sr-only" for="u-role">Role</label>
      <select id="u-role" name="role">
        <option value="">All roles</option>
        <option value="renter"<?= selected($roleF, 'renter') ?>>Renters</option>
        <option value="owner"<?= selected($roleF, 'owner') ?>>Owners</option>
        <option value="admin"<?= selected($roleF, 'admin') ?>>Administrators</option>
      </select>
      <button class="btn btn-primary" type="submit"><?= app_icon('search') ?>Search</button>
    </form>

    <section class="lp-panel lp-panel-flush">
      <div class="lp-table-wrap">
        <table class="lp-table">
          <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Email verified</th><th class="num">Listings</th><th>Sign-in</th><th>Joined</th></tr></thead>
          <tbody>
            <?php if (!$rows): ?><tr><td colspan="8" class="lp-muted-center">No accounts match.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): $rl = user_role($r); $locked = $r['locked_until'] && strtotime($r['locked_until']) > time(); ?>
              <tr>
                <td data-label="Name"><div class="lp-cell-user"><span class="lp-avatar-sm" aria-hidden="true"><?= e(app_initials($r)) ?></span><b><?= e($r['first_name'] . ' ' . $r['family_name']) ?></b></div></td>
                <td data-label="Username">@<?= e($r['username']) ?></td>
                <td data-label="Email"><?= e($r['email']) ?></td>
                <td data-label="Role"><span class="lp-role lp-role-<?= e($rl) ?>"><?= e(['renter' => 'Renter', 'owner' => 'Owner', 'admin' => 'Admin'][$rl]) ?></span></td>
                <td data-label="Email verified"><?= $r['email_verified_at'] ? '<span class="lp-yes">Yes</span>' : '<span class="lp-no">Not yet</span>' ?></td>
                <td data-label="Listings" class="num"><?= e($r['listings']) ?></td>
                <td data-label="Sign-in"><?= $locked ? '<span class="lp-status lp-status-rejected">Locked</span>' : '<span class="lp-muted">Normal</span>' ?></td>
                <td data-label="Joined" class="nowrap"><?= e(date('M j, Y', strtotime($r['created_at']))) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
<?php
app_shell_end();
