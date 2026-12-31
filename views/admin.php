<?php
$tabs = ['users'=>'Accounts', 'queue'=>'Moderation queue', 'listings'=>'Listings',
         'reviews'=>'Reviews', 'categories'=>'Categories', 'history'=>'Action history', 'settings'=>'Marketplace settings'];
$tab = isset($tabs[get('tab')]) ? get('tab') : 'users';
$openCases = row("SELECT COUNT(*) AS total FROM moderation_cases WHERE state='open'")['total'];

function adminFilter(array $states): void
{ ?>
    <form class="actions admin-filter" method="get">
        <input type="hidden" name="page" value="admin">
        <input type="hidden" name="tab" value="<?= escape(get('tab', 'users')) ?>">
        <label>Search <input type="search" name="q" maxlength="100" value="<?= escape(get('q')) ?>"></label>
        <label>Status <select name="state"><?= options($states, get('state', (string) array_key_first($states))) ?></select></label>
        <button class="button secondary">Filter</button>
        <a class="text-link" href="?page=admin&amp;tab=<?= escape(get('tab', 'users')) ?>">Reset</a>
    </form>
<?php }

function adminSearchTerm(): string
{
    return '%' . strtr(get('q'), ['!'=>'!!', '%'=>'!%', '_'=>'!_']) . '%';
}
?>
<section class="wrap inner workspace admin-workspace">
    <h1>Administration</h1>
    <nav class="tabs" aria-label="Manage FarmConnect">
        <?php foreach ($tabs as $key=>$label): ?>
            <a class="chip <?= $tab === $key ? 'selected' : '' ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?> href="?page=admin&amp;tab=<?= $key ?>">
                <?= $label ?><?= $key === 'queue' && $openCases ? ' (' . $openCases . ')' : '' ?>
            </a>
        <?php endforeach ?>
        <a class="chip" href="?page=requests">Requests <?= icon('arrow-right') ?></a>
        <a class="chip" href="?page=messages">Support <?= icon('arrow-right') ?></a>
    </nav>
    <?php if ($tab === 'users'):
        adminFilter([''=>'All accounts', 'active'=>'Active', 'suspended'=>'Suspended', 'pending'=>'Verification pending', 'admins'=>'Administrators']);
        $term = adminSearchTerm();
        $filter = match (get('state')) {
            'active' => ' AND u.active=1',
            'suspended' => ' AND u.active=0',
            'pending' => " AND a.decision='pending' AND u.active=1",
            'admins' => " AND (u.role='admin' OR aa.granted=1)",
            default => '',
        };
        $records = query("SELECT u.id, u.name, u.email, u.role, u.verified, u.active, u.phone, u.district,
                                 a.id AS application_id, a.decision, aa.granted
                          FROM users u LEFT JOIN farmer_applications a ON a.id=(
                              SELECT MAX(id) FROM farmer_applications WHERE user_id=u.id
                          )" . ADMIN_ACCESS_JOIN .
                          "WHERE (u.name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!')" . $filter .
                          " ORDER BY (a.decision='pending' AND u.active=1) DESC, u.id DESC", [$term,$term])->fetchAll(); ?>
        <div class="list">
            <?php foreach ($records as $account): ?>
                <article class="record">
                    <div><h3><?= escape($account['name']) ?></h3>
                        <p><?= ucfirst($account['role']) ?> · <?= escape($account['district']) ?> · <?= escape($account['phone']) ?></p>
                        <small><?= escape($account['email']) ?></small></div>
                    <div class="actions">
                        <?php if (!$account['active']): ?><span class="status declined">Suspended</span><?php endif ?>
                        <?php if ($account['granted']): ?><span class="status accepted">Admin access</span><?php endif ?>
                        <?php if ($account['role'] === 'farmer' && $account['verified']): ?><span class="status accepted">Verified</span><?php endif ?>
                        <?php if ($account['application_id'] && $account['id'] !== $user['id']): ?>
                            <?php $pending = $account['decision'] === 'pending' && $account['active']; ?>
                            <a class="button <?= $pending ? '' : 'secondary' ?>" href="?page=review&amp;id=<?= $account['application_id'] ?>">
                                <?= $pending ? 'Review application' : 'View application' ?>
                            </a>
                        <?php endif ?>
                        <?php if ($user['role'] === 'admin' && $account['role'] !== 'admin' && ($account['active'] || $account['granted'])): ?>
                            <a class="button secondary" href="?page=admin-access&amp;id=<?= $account['id'] ?>">
                                <?= $account['granted'] ? 'Revoke admin access' : 'Grant admin access' ?>
                            </a>
                        <?php endif ?>
                        <?php if ($account['role'] !== 'admin' && $account['id'] !== $user['id']): ?>
                            <a class="button secondary" href="?page=admin-account&amp;id=<?= $account['id'] ?>">Manage account</a>
                        <?php endif ?>
                    </div>
                </article>
            <?php endforeach ?>
            <?php if (!$records): ?><p class="record">No matching accounts.</p><?php endif ?>
        </div>
    <?php elseif ($tab === 'listings'):
        adminFilter([''=>'All listings', 'visible'=>'Visible', 'hidden'=>'Hidden by admin', 'paused'=>'Paused by farmer']);
        $term = adminSearchTerm();
        $filter = match (get('state')) {
            'visible' => ' AND ' . AVAILABLE,
            'hidden' => ' AND p.hidden=1',
            'paused' => ' AND p.published=0',
            default => '',
        };
        $records = query('SELECT p.*, f.name AS farmer, c.name AS category, (' . AVAILABLE . ') AS visible'
                         . CATALOG . "WHERE (p.name LIKE ? ESCAPE '!' OR p.local_name LIKE ? ESCAPE '!'
                          OR f.name LIKE ? ESCAPE '!')" . $filter . ' ORDER BY p.id DESC', [$term,$term,$term])->fetchAll(); ?>
        <div class="list">
            <?php foreach ($records as $item): ?>
                <article class="record">
                    <div class="list-product">
                        <img src="<?= escape(photoUrl($item['photo'])) ?>" alt="">
                        <div><h3><?= escape($item['name']) ?></h3><p><?= escape($item['farmer']) ?> · <?= escape($item['district']) ?></p>
                            <small><?= escape($item['category']) ?> · <?= amount($item['quantity'], $item['unit']) ?> · Rs. <?= number($item['price']) ?> / <?= escape($item['unit']) ?></small>
                        </div>
                    </div>
                    <div class="actions">
                        <span class="status <?= $item['hidden'] ? 'declined' : ($item['visible'] ? 'accepted' : 'pending') ?>">
                            <?= $item['hidden'] ? 'Hidden by admin' : ($item['visible'] ? 'Visible' : 'Unavailable') ?>
                        </span>
                        <a class="button secondary" href="?page=admin-listing&amp;id=<?= $item['id'] ?>">View listing</a>
                    </div>
                </article>
            <?php endforeach ?>
            <?php if (!$records): ?><p class="record">No matching listings.</p><?php endif ?>
        </div>
    <?php elseif ($tab === 'reviews'): ?>
        <?php require ROOT . '/views/admin-reviews.php' ?>
    <?php elseif ($tab === 'queue'): ?>
        <?php require ROOT . '/views/admin-queue.php' ?>
    <?php elseif ($tab === 'history'): ?>
        <?php require ROOT . '/views/admin-history.php' ?>
    <?php elseif ($tab === 'settings'): ?>
        <?php require ROOT . '/views/admin-settings.php' ?>
    <?php else: ?>
        <form method="post" class="paper stack">
            <?= csrfField() ?><input type="hidden" name="action" value="moderate">
            <label>New category name <input name="category" maxlength="45" required></label>
            <label>Reason <textarea name="reason" maxlength="500" rows="2" required></textarea></label>
            <button class="button" name="task" value="new-category"><?= icon('plus') ?>Add category</button>
        </form>
        <div class="list moderation-block">
            <?php foreach (query('SELECT * FROM categories ORDER BY id') as $category): ?>
                <article class="record">
                    <div><h3><?= icon($category['icon']) ?> <?= escape($category['name']) ?></h3>
                        <small><?= $category['active'] ? 'Active' : 'Paused' ?></small>
                    </div>
                    <details class="moderation-form">
                        <summary><?= $category['active'] ? 'Pause category' : 'Restore category' ?></summary>
                        <form class="stack" method="post">
                            <?= csrfField() ?><input type="hidden" name="action" value="moderate">
                            <input type="hidden" name="id" value="<?= $category['id'] ?>">
                            <input type="hidden" name="value" value="<?= (int) !$category['active'] ?>">
                            <label>Reason <textarea name="reason" maxlength="500" rows="2" required></textarea></label>
                            <button class="button secondary" name="task" value="category"><?= $category['active'] ? 'Pause' : 'Restore' ?> category</button>
                        </form>
                    </details>
                </article>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
