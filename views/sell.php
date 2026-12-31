<?php
$verified = $user['role'] === 'farmer' && $user['verified'];
$decision = $application['decision'] ?? '';
?>
<section class="wrap inner verification">
    <a class="back" href="./"><?= icon('arrow-left') ?>Marketplace</a>
    <div class="paper">
        <?php if ($verified): ?>
            <h1>My farm</h1>
            <p>Your farm is verified. Switch to farmer to manage listings and incoming requests.</p>
            <?php require ROOT . '/views/switch.php' ?>
        <?php elseif ($decision === 'pending'): ?>
            <h1>Waiting for verification</h1>
            <p>An administrator will check your details and may call you on <?= escape($user['phone']) ?>. You can keep buying while you wait.</p>
            <?php require ROOT . '/views/farm-details.php' ?>
            <div class="actions">
                <?php if ($role === 'farmer'): require ROOT . '/views/switch.php'; else: ?>
                    <a class="text-link" href="./">Continue shopping <?= icon('arrow-right') ?></a>
                <?php endif ?>
                <a class="text-link" href="?page=support">Contact support</a>
            </div>
        <?php else: ?>
            <h1><?= escape($titles['sell']) ?></h1>
            <?php if ($decision === 'changes'): ?>
                <div class="review-feedback"><strong>Changes requested</strong><p><?= escape($application['review_note']) ?></p></div>
            <?php elseif ($decision === 'approved'): ?>
                <p>Your verification was withdrawn. Review your details and submit a new application to sell again.</p>
            <?php else: ?>
                <p>Buy and sell with one login. An administrator will check your farm details before you can publish a listing.</p>
            <?php endif ?>
            <div class="applicant">
                <div><strong><?= escape($user['name']) ?></strong><small><?= escape($user['phone']) ?></small></div>
                <a class="text-link" href="?page=profile">Edit profile</a>
            </div>
            <form method="post" class="stack">
                <?= csrfField() ?>
                <input type="hidden" name="previous" value="<?= $application['id'] ?? 0 ?>">
                <div class="pair">
                    <label>Farm district
                        <select name="district" required><?= options(array_combine(DISTRICTS, DISTRICTS), post('district', $application['farm_district'] ?? $user['district'])) ?></select>
                    </label>
                    <label>Municipality and ward
                        <input name="locality" maxlength="120" required placeholder="Panchkhal, Ward 4" value="<?= escape(post('locality', $application['locality'] ?? '')) ?>">
                    </label>
                </div>
                <label>What do you grow or raise?
                    <input name="products" maxlength="250" required placeholder="Tomatoes, maize, goats" value="<?= escape(post('products', $application['products'] ?? '')) ?>">
                </label>
                <label>How can we verify your farm?
                    <select name="method" id="verification-method" required>
                        <option value="">Choose a method</option>
                        <?= options(VERIFICATION_METHODS, post('method', $application['method'] ?? '')) ?>
                    </select>
                </label>
                <label><span id="evidence-label">Verification details</span>
                    <textarea name="evidence" rows="2" maxlength="250" required aria-describedby="evidence-hint"><?= escape(post('evidence', $application['evidence'] ?? '')) ?></textarea>
                    <small id="evidence-hint">Enter the issuing organisation and reference number, or suggest a time for a farm visit.</small>
                </label>
                <small>Only you and FarmConnect administrators can see these details. Keep personal ID numbers private.</small>
                <button name="action" value="apply-farmer" class="button"><?= $decision === 'changes' ? 'Resubmit application' : 'Submit for verification' ?> <?= icon('arrow-right') ?></button>
            </form>
        <?php endif ?>
    </div>
</section>
