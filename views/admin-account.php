<?php
$target = $targetAccount;
$canModerate = $target['role'] !== 'admin' && $target['id'] !== $user['id'];
$caseId = (int) get('case');
$version = moderationVersion($target, ['name','district']);
$keepEdit = post('task') === 'edit-account' && post('version') === $version;
?>
<section class="wrap narrow inner moderation-detail">
    <a class="back" href="<?= $caseId > 0 ? '?page=admin-case&amp;id=' . $caseId : '?page=admin&amp;tab=users' ?>"><?= icon('arrow-left') ?><?= $caseId > 0 ? 'Review case' : 'Accounts' ?></a>
    <div class="paper">
        <h1><?= escape($target['name']) ?></h1>
        <p><?= ucfirst($target['role']) ?> · <?= escape($target['email']) ?> · <?= escape($target['district']) ?></p>
        <div class="actions moderation-block">
            <span class="status <?= $target['active'] ? 'accepted' : 'declined' ?>"><?= $target['active'] ? 'Active' : 'Suspended' ?></span>
            <?php if ($target['verified']): ?><span class="status accepted">Verified</span><?php endif ?>
            <?php if ($target['granted'] || $target['role'] === 'admin'): ?><span class="status accepted">Administrator</span><?php endif ?>
        </div>
        <?php if ($canModerate && !$target['granted']): ?>
            <details class="moderation-form" <?= $keepEdit ? 'open' : '' ?>>
                <summary>Correct name or district</summary>
                <form class="stack" method="post">
                    <?= csrfField() ?><input type="hidden" name="action" value="moderate">
                    <input type="hidden" name="version" value="<?= $version ?>">
                    <label>Name <input name="name" required maxlength="80" value="<?= escape($keepEdit ? post('name') : $target['name']) ?>"></label>
                    <label>District <select name="district" required><?= options(array_combine(DISTRICTS, DISTRICTS), $keepEdit ? post('district') : $target['district']) ?></select></label>
                    <label>Reason shown to the account holder <textarea name="reason" rows="2" maxlength="500" required><?= $keepEdit ? escape(post('reason')) : '' ?></textarea></label>
                    <button class="button" name="task" value="edit-account">Save profile correction</button>
                </form>
            </details>
        <?php elseif ($canModerate): ?><p>The primary administrator can revoke this account’s admin access from Accounts before it can be warned, edited or suspended.</p><?php endif ?>
        <?php
        $actions = [];
        if ($canModerate && !$target['granted']) {
            $actions = ['warn'=>'Issue warning', 'access'=>$target['active'] ? 'Suspend account' : 'Restore account'];
        }
        if ($canModerate && $target['role'] === 'farmer' && $target['verified']) {
            $actions['revoke'] = 'Revoke farmer verification';
        }
        foreach ($actions as $task=>$label): ?>
            <details class="moderation-form" <?= post('task') === $task ? 'open' : '' ?>>
                <summary><?= $label ?></summary>
                <form class="stack" method="post">
                    <?= csrfField() ?><input type="hidden" name="action" value="moderate">
                    <?php if ($task === 'access'): ?><input type="hidden" name="value" value="<?= (int) !$target['active'] ?>"><?php endif ?>
                    <label>Reason shown to the account holder <textarea name="reason" rows="2" maxlength="500" required><?= post('task') === $task ? escape(post('reason')) : '' ?></textarea></label>
                    <button class="button secondary" name="task" value="<?= $task ?>"><?= $label ?></button>
                </form>
            </details>
        <?php endforeach ?>
    </div>
</section>
