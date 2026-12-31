<?php
declare(strict_types=1);

// Keep each decision, including revocations. Only the latest decision grants access.
const ADMIN_ACCESS_JOIN = ' LEFT JOIN admin_access aa ON aa.id=(
    SELECT MAX(id) FROM admin_access WHERE user_id=u.id
) ';

function accessTarget(int $id): ?array
{
    return row("SELECT u.id, u.name, u.email, u.role, u.active, aa.id AS change_id, aa.granted
                FROM users u" . ADMIN_ACCESS_JOIN . "WHERE u.id=? AND u.role<>'admin'", [$id]);
}

function changeAdminAccess(): never
{
    global $user;
    requireRole('admin');
    if ($user['role'] !== 'admin') {
        throw new DomainException('Only the primary administrator can change admin access.');
    }
    $password = $_POST['password'] ?? null;
    $owner = row("SELECT password_hash FROM users WHERE id=? AND role='admin' AND active=1", [$user['id']]);
    if (!$owner || !is_string($password) || !password_verify($password, $owner['password_hash'])) {
        throw new DomainException('Check your administrator password and try again.');
    }
    $id = (int) get('id');
    $grant = post('decision') === 'grant';
    transaction(function () use ($id, $grant, $user) {
        // Serialize changes with other admins and account suspension.
        if (!row("SELECT id FROM users WHERE id=? AND role<>'admin' FOR UPDATE", [$id])) {
            throw new DomainException('Choose a buyer or farmer account.');
        }
        $target = accessTarget($id);
        if (!in_array(post('decision'), ['grant', 'revoke'], true)
            || post('change_id') !== (string) ($target['change_id'] ?? 0)
            || $grant === (bool) $target['granted']) {
            throw new DomainException('Access has changed. Review the current account status.');
        }
        if ($grant && !$target['active']) {
            throw new DomainException('Restore this account before granting admin access.');
        }
        query('INSERT INTO admin_access (user_id, changed_by, granted) VALUES (?, ?, ?)',
              [$id, $user['id'], (int) $grant]);
        recordModeration($grant ? 'admin-granted' : 'admin-revoked', 'Primary administrator updated access.', $id);
    });
    redirect('?page=admin', $grant ? 'Admin access granted. Ask them to log in again.' : 'Admin access revoked.');
}

function adminAccount(int $id): ?array
{
    return row('SELECT u.id, u.name, u.email, u.role, u.active, u.verified, u.phone, u.district, aa.granted
                FROM users u' . ADMIN_ACCESS_JOIN . 'WHERE u.id=?', [$id]);
}

function adminListing(int $id): ?array
{
    return row('SELECT p.*, f.name AS farmer, c.name AS category' . CATALOG . 'WHERE p.id=?', [$id]);
}

function moderateAccount(int $id, string $task, string $reason): void
{
    global $user;
    transaction(function () use ($user, $id, $task, $reason) {
        row('SELECT id FROM users WHERE id=? FOR UPDATE', [$id]);
        $target = adminAccount($id);
        if (!$target || $id === $user['id'] || $target['role'] === 'admin') {
            throw new DomainException('This account is unavailable for moderation.');
        }
        if ($target['granted'] && in_array($task, ['access', 'edit-account', 'warn'], true)) {
            throw new DomainException('The primary administrator must revoke admin access first.');
        }
        $changes = [];
        switch ($task) {
            case 'access':
                $enabled = post('value');
                if (!in_array($enabled, ['0','1'], true) || (bool) $enabled === (bool) $target['active']) {
                    throw new DomainException('Account status has changed. Review the current status.');
                }
                query('UPDATE users SET active=? WHERE id=?', [(int) $enabled, $id]);
                $action = $enabled === '1' ? 'account-restored' : 'account-suspended';
                break;
            case 'revoke':
                if ($target['role'] !== 'farmer' || !$target['verified']) {
                    throw new DomainException('This account has no active farmer verification.');
                }
                query('UPDATE users SET verified=0 WHERE id=?', [$id]);
                $action = 'verification-revoked';
                break;
            case 'warn':
                $action = 'account-warned';
                break;
            case 'edit-account':
                // Credentials and contact details are managed by the account holder.
                checkModerationVersion($target, ['name','district']);
                $fields = ['name'=>requireText('name', 'the account name', 80), 'district'=>validateDistrict()];
                $changes = moderationChanges($target, $fields);
                query('UPDATE users SET name=?, district=? WHERE id=?', [...array_values($fields), $id]);
                $action = 'account-edited';
                break;
        }
        recordModeration($action, $reason, $id, changes: $changes);
    });
}

function moderationVersion(array $object, array $fields): string
{
    $data = array_intersect_key($object, array_flip($fields));
    // This detects stale forms. Authorization is checked separately.
    return hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
}

function checkModerationVersion(array $object, array $fields): void
{
    if (post('version') !== moderationVersion($object, $fields)) {
        throw new DomainException('These details changed. Review the current values before saving.');
    }
}

function moderationChanges(array $old, array $fields): array
{
    $changes = [];
    foreach ($fields as $key=>$value) {
        if ($old[$key] !== $value) {
            $changes[$key] = ['before'=>$old[$key], 'after'=>$value];
        }
    }
    if (!$changes) {
        throw new DomainException('Change at least one field before saving.');
    }
    return $changes;
}

function moderateListing(int $id, string $task, string $reason): void
{
    global $user;
    transaction(function () use ($user, $id, $task, $reason) {
        // Use the seller lock before the product lock, as in account moderation and appeals.
        $owner = row('SELECT farmer_id FROM products WHERE id=?', [$id]);
        if (!$owner || $owner['farmer_id'] === $user['id']) {
            throw new DomainException('This listing is unavailable for moderation.');
        }
        row('SELECT id FROM users WHERE id=? FOR UPDATE', [$owner['farmer_id']]);
        $item = row('SELECT * FROM products WHERE id=? FOR UPDATE', [$id]);
        if ((string) $item['revision'] !== post('revision')) {
            throw new DomainException('This listing changed. Review the current details before saving.');
        }
        $changes = [];
        if ($task === 'visibility') {
            $hidden = post('value');
            if (!in_array($hidden, ['0','1'], true) || (bool) $hidden === (bool) $item['hidden']) {
                throw new DomainException('Listing visibility has changed. Review the current status.');
            }
            query('UPDATE products SET hidden=?, revision=revision+1 WHERE id=?', [(int) $hidden, $id]);
            $action = $hidden === '1' ? 'listing-hidden' : 'listing-restored';
        } else {
            $fields = ['name'=>requireText('name', 'a product name', 90),
                       'local_name'=>requireText('local_name', 'the local name', 100, true),
                       'description'=>requireText('description', 'a description', 1200)];
            $changes = moderationChanges($item, $fields);
            query('UPDATE products SET name=?, local_name=?, description=?, revision=revision+1 WHERE id=?',
                  [...array_values($fields), $id]);
            $action = 'listing-edited';
        }
        recordModeration($action, $reason, $item['farmer_id'], $id, changes: $changes);
    });
}

function moderateCategory(int $id, string $task, string $reason): void
{
    global $db;
    try {
        transaction(function () use ($db, $id, $task, $reason) {
            if ($task === 'new-category') {
                query('INSERT INTO categories (name) VALUES (?)', [requireText('category', 'a category name', 45)]);
                recordModeration('category-added', $reason, category: (int) $db->lastInsertId());
                return;
            }
            $enabled = post('value');
            $category = row('SELECT active FROM categories WHERE id=? FOR UPDATE', [$id]);
            if (!$category || !in_array($enabled, ['0','1'], true) || (bool) $enabled === (bool) $category['active']) {
                throw new DomainException('Review the current category status.');
            }
            query('UPDATE categories SET active=? WHERE id=?', [(int) $enabled, $id]);
            recordModeration($enabled === '1' ? 'category-restored' : 'category-paused', $reason, category: $id);
        });
    } catch (PDOException $error) {
        if (($error->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('This category already exists.');
        }
        throw $error;
    }
}

function updateMarketplaceSettings(string $reason): void
{
    transaction(function () use ($reason) {
        $fields = ['description'=>requireText('description', 'a marketplace description', 250),
                   'announcement'=>requireText('announcement', 'an announcement', 350, true)];
        // Ensure there is a single row to lock, even on a fresh installation.
        $settings = marketplaceSettings();
        query('INSERT INTO marketplace_settings (id, description, announcement) VALUES (1, ?, ?)
               ON DUPLICATE KEY UPDATE id=1', array_values($settings));
        $settings = marketplaceSettings(true);
        checkModerationVersion($settings, array_keys($fields));
        $changes = moderationChanges($settings, $fields);
        query('UPDATE marketplace_settings SET description=?, announcement=? WHERE id=1', array_values($fields));
        recordModeration('marketplace-edited', $reason, changes: $changes);
    });
}

function moderate(): never
{
    global $page;
    requireRole('admin');
    $id = $page === 'admin' ? (int) post('id') : (int) get('id');
    $task = post('task');
    $reason = requireText('reason', 'a reason for this action', 500);
    if ($page === 'admin-account' && in_array($task, ['access','revoke','warn','edit-account'], true)) {
        moderateAccount($id, $task, $reason);
    } elseif ($page === 'admin-listing' && in_array($task, ['visibility','edit-listing'], true)) {
        moderateListing($id, $task, $reason);
    } elseif ($page === 'admin-review' && $task === 'review-visibility') {
        moderateReview($id, $reason);
    } elseif ($page === 'admin' && get('tab') === 'categories' && in_array($task, ['category','new-category'], true)) {
        moderateCategory($id, $task, $reason);
    } elseif ($page === 'admin' && get('tab') === 'settings' && $task === 'edit-marketplace') {
        updateMarketplaceSettings($reason);
    } else {
        throw new DomainException('Choose a moderation action for this page.');
    }
    $back = $page === 'admin' ? '?page=admin&tab=' . get('tab') : '?page=' . $page . '&id=' . $id;
    if (($caseId = (int) get('case')) > 0 && $page !== 'admin') {
        $back .= '&case=' . $caseId;
    }
    redirect($back, 'Changes saved and recorded.');
}
