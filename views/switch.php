<?php if ($role === 'admin' && $user['can_admin']): ?>
    <form class="mode-switch" method="post">
        <?= csrfField() ?><input type="hidden" name="action" value="switch-mode">
        <button class="text-link" name="mode" value="buyer"><?= icon('shopping-basket') ?> Switch to buyer</button>
        <?php if ($user['role'] === 'farmer'): ?>
            <button class="text-link" name="mode" value="farmer"><?= icon('sprout') ?> Switch to farmer</button>
        <?php endif ?>
    </form>
<?php elseif ($user['role'] === 'buyer'): ?>
    <a class="text-link" href="?page=sell"><?= icon('sprout') ?> Become a farmer</a>
<?php elseif ($user['role'] === 'farmer'): ?>
    <form class="mode-switch" method="post">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="switch-mode">
        <?php if ($role === 'farmer'): ?>
            <button class="text-link" name="mode" value="buyer"><?= icon('shopping-basket') ?> Switch to buyer</button>
        <?php else: ?>
            <button class="text-link" name="mode" value="farmer"><?= icon('sprout') ?> Switch to farmer</button>
        <?php endif ?>
    </form>
<?php endif ?>
