<?php $caseId = (int) get('case'); ?>
<section class="wrap narrow inner moderation-detail">
    <a class="back" href="<?= $caseId > 0 ? '?page=admin-case&amp;id=' . $caseId : '?page=admin&amp;tab=reviews' ?>"><?= icon('arrow-left') ?><?= $caseId > 0 ? 'Review case' : 'Reviews' ?></a>
    <div class="paper">
        <h1>Review of <?= escape($listingReview['product']) ?></h1>
        <p><?= escape($listingReview['buyer']) ?> · <?= $listingReview['rating'] ?> / 5 · <?= moderationDate($listingReview['created_at']) ?></p>
        <span class="status <?= $listingReview['hidden'] ? 'declined' : 'accepted' ?>"><?= $listingReview['hidden'] ? 'Hidden by admin' : 'Public review' ?></span>
        <?php if ($listingReview['body'] !== ''): ?><p><?= nl2br(escape($listingReview['body'])) ?></p><?php endif ?>
        <div class="actions moderation-block">
            <a class="text-link" href="?page=admin-listing&amp;id=<?= $listingReview['product_id'] ?>">View listing</a>
            <a class="text-link" href="?page=requests&amp;id=<?= $listingReview['request_id'] ?>">View purchase request</a>
        </div>
        <?php if (!in_array($user['id'], [$listingReview['buyer_id'], $listingReview['farmer_id']], true)): ?>
            <form method="post" class="stack moderation-block">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="moderate">
                <input type="hidden" name="revision" value="<?= $listingReview['revision'] ?>">
                <input type="hidden" name="value" value="<?= (int) !$listingReview['hidden'] ?>">
                <label>Reason shown to the buyer
                    <textarea name="reason" maxlength="500" rows="3" required><?= escape(post('reason')) ?></textarea>
                </label>
                <button class="button secondary" name="task" value="review-visibility"><?= $listingReview['hidden'] ? 'Restore review' : 'Hide review' ?></button>
            </form>
        <?php else: ?><p>Another administrator must moderate this review.</p><?php endif ?>
    </div>
</section>
