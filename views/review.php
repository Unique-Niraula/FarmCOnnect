<section class="wrap inner verification">
    <a class="back" href="?page=admin"><?= icon('arrow-left') ?>Accounts</a>
    <div class="paper">
        <h1>Farmer application</h1>
        <div class="applicant">
            <div><strong><?= escape($application['name']) ?></strong><small><?= escape($application['email']) ?></small></div>
            <a class="text-link" href="tel:<?= escape($application['phone']) ?>"><?= icon('phone') ?> <?= escape($application['phone']) ?></a>
        </div>
        <?php require ROOT . '/views/farm-details.php' ?>
        <?php if ($application['decision'] !== 'pending'): ?>
            <h3><?= $application['decision'] === 'approved' ? 'Approved' : 'Changes requested' ?></h3>
            <small><?= escape($application['reviewer']) ?> · <?= messageTime($application['reviewed_at']) ?></small>
            <p><?= escape($application['review_note']) ?></p>
        <?php elseif (!$application['active']): ?>
            <p>Review is paused while this account is suspended.</p>
        <?php else: ?>
            <p><?= match ($application['method']) {
                'visit' => 'Arrange a visit with the applicant. Verify only after confirming the farm and products in person.',
                'registration' => 'Check the registration number, applicant and farm location with the issuing office before approving.',
                'cooperative' => 'Contact the cooperative through its official number to confirm membership and farming activity before approving.',
            } ?></p>
            <form method="post" class="stack">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="review-farmer">
                <label>Review note
                    <textarea name="review_note" rows="3" required maxlength="500" placeholder="Record how you verified the farm, or explain what needs correcting."><?= escape(post('review_note')) ?></textarea>
                    <small>If you request changes, the applicant will see this note. Approval notes stay private to administrators.</small>
                </label>
                <div class="actions">
                    <button class="button" name="decision" value="approved"><?= icon('check') ?>Verify farmer</button>
                    <button class="button secondary" name="decision" value="changes">Request changes</button>
                </div>
            </form>
        <?php endif ?>
    </div>
</section>
