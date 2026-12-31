<?php
$caseId = (int) get('case');
$keepEdit = post('task') === 'edit-listing' && post('revision') === (string) $item['revision'];
?>
<section class="wrap narrow inner moderation-detail">
    <a class="back" href="<?= $caseId > 0 ? '?page=admin-case&amp;id=' . $caseId : '?page=admin&amp;tab=listings' ?>"><?= icon('arrow-left') ?><?= $caseId > 0 ? 'Review case' : 'Listings' ?></a>
    <div class="paper">
        <div class="list-product">
            <img src="<?= escape(photoUrl($item['photo'])) ?>" alt="">
            <div>
                <h1><?= escape($item['name']) ?></h1>
                <p><?= escape($item['farmer']) ?> · <?= escape($item['category']) ?> · <?= pickup($item) ?></p>
                <small>Rs. <?= number($item['price']) ?> / <?= escape($item['unit']) ?> · <?= amount($item['quantity'], $item['unit']) ?> in stock</small>
            </div>
        </div>
        <p><?= nl2br(escape($item['description'])) ?></p>
        <?php if ($item['hidden']): ?><p><span class="status declined">Hidden by admin</span></p><?php endif ?>
        <?php if ($item['farmer_id'] !== $user['id']): ?>
            <details class="moderation-form" <?= $keepEdit ? 'open' : '' ?>>
                <summary>Correct title or description</summary>
                <form class="stack" method="post">
                    <?= csrfField() ?><input type="hidden" name="action" value="moderate">
                    <input type="hidden" name="revision" value="<?= $item['revision'] ?>">
                    <label>Title <input name="name" maxlength="90" required value="<?= escape($keepEdit ? post('name') : $item['name']) ?>"></label>
                    <label>Local title <input name="local_name" maxlength="100" value="<?= escape($keepEdit ? post('local_name') : $item['local_name']) ?>"></label>
                    <label>Description <textarea name="description" maxlength="1200" rows="5" required><?= escape($keepEdit ? post('description') : $item['description']) ?></textarea></label>
                    <label>Reason shown to the farmer <textarea name="reason" maxlength="500" rows="2" required><?= $keepEdit ? escape(post('reason')) : '' ?></textarea></label>
                    <button class="button" name="task" value="edit-listing">Save listing correction</button>
                </form>
            </details>
            <details class="moderation-form" <?= post('task') === 'visibility' ? 'open' : '' ?>>
                <summary><?= $item['hidden'] ? 'Restore listing visibility' : 'Hide listing' ?></summary>
                <form class="stack" method="post">
                    <?= csrfField() ?><input type="hidden" name="action" value="moderate">
                    <input type="hidden" name="revision" value="<?= $item['revision'] ?>">
                    <input type="hidden" name="value" value="<?= (int) !$item['hidden'] ?>">
                    <label>Reason shown to the farmer <textarea name="reason" maxlength="500" rows="2" required><?= post('task') === 'visibility' ? escape(post('reason')) : '' ?></textarea></label>
                    <button class="button secondary" name="task" value="visibility"><?= $item['hidden'] ? 'Restore visibility' : 'Hide listing' ?></button>
                </form>
            </details>
        <?php endif ?>
    </div>
</section>
