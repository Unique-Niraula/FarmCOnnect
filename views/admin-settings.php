<?php
$settings = marketplaceSettings();
$version = moderationVersion($settings, ['description','announcement']);
$keepEdit = post('task') === 'edit-marketplace' && post('version') === $version;
?>
<form method="post" class="paper stack">
    <h2>Marketplace settings</h2>
    <?= csrfField() ?>
    <input type="hidden" name="action" value="moderate">
    <input type="hidden" name="version" value="<?= $version ?>">
    <label>Homepage description
        <input name="description" maxlength="250" required value="<?= escape($keepEdit ? post('description') : $settings['description']) ?>">
    </label>
    <label>Homepage announcement (optional)
        <textarea name="announcement" maxlength="350" rows="3"><?= escape($keepEdit ? post('announcement') : $settings['announcement']) ?></textarea>
    </label>
    <label>Reason
        <textarea name="reason" maxlength="500" rows="2" required><?= $keepEdit ? escape(post('reason')) : '' ?></textarea>
    </label>
    <button class="button" name="task" value="edit-marketplace">Save marketplace settings</button>
</form>
