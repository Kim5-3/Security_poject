<?php
declare(strict_types=1);

/*
 * /listings - Browse Boarding Houses (renters; owners and admins may look too).
 * Shows ONLY approved listings. Filters are read with listing_filters()
 * (lengths limited, numbers checked) and bound as prepared-statement
 * parameters in listing_search().
 */

$user = require_login();
$f = listing_filters($_GET);
[$rows, $total] = listing_search($f);
$pages = max(1, (int)ceil($total / LISTING_PAGE_SIZE));
$covers = listing_covers(array_column($rows, 'id'));
$active = user_role($user) === 'renter' ? 'browse' : '';
$filtered = $f['q'] !== '' || $f['location'] !== '' || $f['min'] !== null || $f['max'] !== null || $f['available'];

$pageUrl = static function (int $p) use ($f): string {
    $q = array_filter([
        'q' => $f['q'], 'location' => $f['location'], 'min' => $f['min'], 'max' => $f['max'],
        'available' => $f['available'] ? '1' : null, 'sort' => $f['sort'] !== 'newest' ? $f['sort'] : null, 'page' => $p > 1 ? $p : null,
    ], static fn ($v) => $v !== null && $v !== '');
    return '/listings' . ($q ? '?' . http_build_query($q) : '');
};

app_shell_start('Browse Boarding Houses', $user, $active);
app_page_head('Browse Boarding Houses', 'Approved boarding houses in Cabadbaran City.');
?>
    <form class="lp-filters" method="get" action="/listings" role="search" aria-label="Search and filter">
      <div class="lp-f lp-f-wide"><label for="f-q">Boarding house name</label><span class="lp-input-icon"><?= app_icon('search') ?><input id="f-q" type="search" name="q" maxlength="80" value="<?= e($f['q']) ?>" placeholder="Search by name"></span></div>
      <div class="lp-f lp-f-wide"><label for="f-loc">Location</label><span class="lp-input-icon"><?= app_icon('pin') ?><input id="f-loc" type="search" name="location" maxlength="80" value="<?= e($f['location']) ?>" placeholder="Barangay or street"></span></div>
      <div class="lp-f"><label for="f-min">Min price (₱)</label><span class="lp-input-icon"><?= app_icon('peso') ?><input id="f-min" type="number" name="min" min="0" max="<?= LISTING_PRICE_MAX ?>" step="100" value="<?= e($f['min']) ?>" placeholder="0"></span></div>
      <div class="lp-f"><label for="f-max">Max price (₱)</label><span class="lp-input-icon"><?= app_icon('peso') ?><input id="f-max" type="number" name="max" min="0" max="<?= LISTING_PRICE_MAX ?>" step="100" value="<?= e($f['max']) ?>" placeholder="Any"></span></div>
      <div class="lp-f"><label for="f-sort">Sort by</label>
        <select id="f-sort" name="sort">
          <option value="newest"<?= selected($f['sort'], 'newest') ?>>Newest</option>
          <option value="price_asc"<?= selected($f['sort'], 'price_asc') ?>>Price: low to high</option>
          <option value="price_desc"<?= selected($f['sort'], 'price_desc') ?>>Price: high to low</option>
        </select>
      </div>
      <label class="lp-check"><input type="checkbox" name="available" value="1"<?= $f['available'] ? ' checked' : '' ?>><span>Rooms available only</span></label>
      <div class="lp-filter-actions">
        <button class="btn btn-primary" type="submit"><?= app_icon('search') ?>Search</button>
        <?php if ($filtered || $f['sort'] !== 'newest'): ?><a class="btn btn-ghost" href="/listings">Clear</a><?php endif; ?>
      </div>
    </form>

    <p class="lp-count" aria-live="polite"><b><?= e($total) ?></b> boarding house<?= $total === 1 ? '' : 's' ?> found<?= $f['min'] !== null && $f['max'] !== null && $f['min'] > $f['max'] ? ' — the minimum price is higher than the maximum' : '' ?></p>

    <?php if (!$rows): ?>
      <div class="lp-empty"><?= app_icon('search') ?><b>No boarding houses match your search</b><p>Try a different name or location, or widen the price range.</p><?php if ($filtered): ?><a class="btn btn-ghost" href="/listings">Clear filters</a><?php endif; ?></div>
    <?php else: ?>
      <div class="lp-grid">
        <?php foreach ($rows as $l): ?><?= listing_card($l, $covers[(int)$l['id']] ?? null) ?><?php endforeach; ?>
      </div>
      <?php if ($pages > 1): ?>
        <nav class="lp-pager" aria-label="Pages">
          <?php if ($f['page'] > 1): ?><a href="<?= e($pageUrl($f['page'] - 1)) ?>"><?= app_icon('back') ?>Previous</a><?php endif; ?>
          <span>Page <?= e(min($f['page'], $pages)) ?> of <?= e($pages) ?></span>
          <?php if ($f['page'] < $pages): ?><a href="<?= e($pageUrl($f['page'] + 1)) ?>">Next<?= app_icon('arrow') ?></a><?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
<?php
app_shell_end();
