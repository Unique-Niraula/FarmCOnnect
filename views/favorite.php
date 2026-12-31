<?php if (in_array($role, ['buyer','visitor'], true)):
    $liked = isset($savedIds[$product['id']]); ?>
    <form method="post" class="favorite">
        <?= csrfField() ?><input type="hidden" name="id" value="<?= $product['id'] ?>">
        <input type="hidden" name="save" value="<?= (int) !$liked ?>">
        <button name="action" value="favorite" class="icon-button" aria-label="Save <?= escape($product['name']) ?>" aria-pressed="<?= $liked ? 'true' : 'false' ?>"><?= icon('heart') ?></button>
    </form>
<?php endif ?>
