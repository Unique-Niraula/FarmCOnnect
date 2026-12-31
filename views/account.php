<?php
$registration = $page === 'register';
$login = $page === 'login';
$accountRole = post('role', get('role') === 'farmer' ? 'farmer' : 'buyer');
$backToItem = (int) get('product') ? '&amp;product=' . (int) get('product') : '';
if (get('next') === 'support') {
    $backToItem = '&amp;next=support';
} elseif ($registration && $accountRole === 'farmer') {
    $backToItem = '&amp;next=sell';
} elseif ($login && get('next') === 'sell') {
    $backToItem = '&amp;role=farmer';
}
?>
<section class="wrap narrow inner">
    <div class="paper">
        <h1><?= escape($titles[$page]) ?></h1>
        <?php if ($login && get('next') === 'sell'): ?><p>Use your existing FarmConnect login to start selling or manage your farm.</p><?php endif ?>
        <?php if ($page === 'profile'): ?><p class="profile-email"><?= ucfirst($role) ?> · <?= escape($user['email']) ?></p><?php endif ?>
        <form method="post" class="stack">
            <?= csrfField() ?>
            <?php if ($registration): ?>
                <fieldset class="roles">
                    <legend>What would you like to do?</legend>
                    <label><input type="radio" name="role" value="buyer" <?= $accountRole === 'buyer' ? 'checked' : '' ?>><?= icon('shopping-basket') ?>Buy products</label>
                    <label><input type="radio" name="role" value="farmer" <?= $accountRole === 'farmer' ? 'checked' : '' ?>><?= icon('sprout') ?>Sell products</label>
                </fieldset>
                <small id="farmer-hint" <?= $accountRole !== 'farmer' ? 'hidden' : '' ?>>Next, you’ll enter your farm details for verification. Already a buyer? <a class="text-link" href="?page=login&amp;next=sell">Log in to start selling</a>.</small>
            <?php endif ?>
            <?php if (!$login): ?>
                <label>Full name<input name="name" autocomplete="name" maxlength="80" required value="<?= escape(post('name', $user['name'] ?? '')) ?>"></label>
                <div class="pair">
                    <label>Mobile number<input type="tel" name="phone" maxlength="20" autocomplete="tel" required placeholder="98XXXXXXXX" value="<?= escape(post('phone', $user['phone'] ?? '')) ?>"></label>
                    <label>District<select name="district" required><option value="">Select district</option><?= options(array_combine(DISTRICTS, DISTRICTS), post('district', $user['district'] ?? '')) ?></select></label>
                </div>
            <?php endif ?>
            <?php if ($registration || $login): ?>
                <label>Email address<input type="email" name="email" autocomplete="email" maxlength="190" required value="<?= escape(post('email')) ?>"></label>
                <label>Password<input type="password" name="password" required <?= $login ? 'autocomplete="current-password"' : 'autocomplete="new-password" minlength="8" maxlength="72" placeholder="At least 8 characters"' ?>></label>
            <?php endif ?>
            <button class="button" name="action" value="<?= $page ?>"><?= $registration ? 'Create account' : ($login ? 'Log in' : 'Save profile') ?><?= icon('arrow-right') ?></button>
        </form>
        <?php if ($registration): ?><p>Already registered? <a class="text-link" href="?page=login<?= $backToItem ?>">Log in</a></p>
        <?php elseif ($login): ?><p>New to FarmConnect? <a class="text-link" href="?page=register<?= $backToItem ?>">Create an account</a></p>
        <?php elseif ($role !== 'admin'): ?>
            <div class="profile-selling">
                <?php require ROOT . '/views/switch.php' ?>
                <?php if ($user['role'] === 'farmer' && !$user['verified']): ?>
                    <a class="text-link" href="?page=sell">Farmer verification <?= icon('arrow-right') ?></a>
                <?php endif ?>
            </div>
        <?php endif ?>
    </div>
</section>
