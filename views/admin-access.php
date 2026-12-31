<?php $revoking = (bool) $targetAccount['granted']; ?>
<section class="wrap narrow inner">
    <a class="back" href="?page=admin"><?= icon('arrow-left') ?>Accounts</a>
    <div class="paper">
        <h1><?= $revoking ? 'Revoke admin access' : 'Grant admin access' ?></h1>
        <p><strong><?= escape($targetAccount['name']) ?></strong><br><?= escape($targetAccount['email']) ?></p>
        <?php if (!$revoking && !$targetAccount['active']): ?>
            <p>Restore this account before granting admin access.</p>
        <?php else: ?>
            <?php if ($revoking): ?>
                <p>Their dashboard access ends on their next request. They can still use their buyer or farmer account.</p>
            <?php else: ?>
                <p>They can review farmer applications, moderate accounts, listings and categories, monitor requests, and answer support messages. They can open Administration after signing in with their own account.</p>
            <?php endif ?>
            <form method="post" class="stack">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="admin-access">
                <input type="hidden" name="change_id" value="<?= $targetAccount['change_id'] ?? 0 ?>">
                <label>Your administrator password
                    <input type="password" name="password" autocomplete="current-password" required>
                </label>
                <button class="button" name="decision" value="<?= $revoking ? 'revoke' : 'grant' ?>">
                    <?= $revoking ? 'Revoke admin access' : 'Grant admin access' ?>
                </button>
            </form>
        <?php endif ?>
    </div>
</section>
