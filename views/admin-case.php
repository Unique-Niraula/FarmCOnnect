<?php
$evidence = $case['evidence'] ? json_decode($case['evidence'], true) : [];
$outcomes = ['resolved'=>'Resolved', 'dismissed'=>'Dismissed'];
if ($case['kind'] === 'appeal') {
    $outcomes = ['overturn'=>'Reverse decision', 'dismissed'=>'Uphold decision', 'resolved'=>'Close without changing decision'];
}
?>
<section class="wrap narrow inner moderation-detail">
    <a class="back" href="?page=admin&amp;tab=queue"><?= icon('arrow-left') ?>Moderation queue</a>
    <div class="paper">
        <small>Case #<?= $case['id'] ?> · <?= moderationDate($case['created_at']) ?></small>
        <h1><?= CASE_TYPES[$case['kind']] ?></h1>
        <span class="status <?= $case['state'] === 'open' ? 'pending' : 'accepted' ?>"><?= CASE_STATES[$case['state']] ?></span>
        <dl class="moderation-changes">
            <dt>Submitted by</dt><dd><?= escape($case['reporter']) ?></dd>
            <dt>Account</dt><dd><?= escape($case['subject']) ?></dd>
            <?php if ($case['product']): ?><dt>Listing</dt><dd><?= escape($case['product']) ?></dd><?php endif ?>
            <?php if ($case['request_id']): ?><dt>Purchase request</dt><dd>#<?= $case['request_id'] ?></dd><?php endif ?>
            <?php if ($case['kind'] === 'appeal'): ?>
                <dt>Decision under appeal</dt>
                <dd><?= escape(MODERATION_ACTIONS[$case['appealed_action']]) ?> · <?= nl2br(escape($case['appealed_reason'])) ?></dd>
            <?php else: ?>
                <dt>Report reason</dt><dd><?= escape(REPORT_REASONS[$case['kind']][$case['reason']]) ?></dd>
            <?php endif ?>
            <dt>Submitted details</dt><dd><?= nl2br(escape($case['details'])) ?></dd>
        </dl>
        <?php if ($evidence): ?>
            <details class="moderation-form"><summary>Details at time of report</summary>
                <dl class="moderation-changes">
                    <?php foreach (array_filter($evidence, static fn($value) => $value !== '') as $label=>$value): ?>
                        <dt><?= escape($label) ?></dt>
                        <?php if ($label === 'Photo'): ?><dd><img class="report-photo" src="<?= escape(photoUrl($value)) ?>" alt="Listing photo at time of report"></dd>
                        <?php else: ?><dd><?= nl2br(escape($value)) ?></dd><?php endif ?>
                    <?php endforeach ?>
                </dl>
            </details>
        <?php endif ?>
        <div class="actions moderation-block">
            <a class="button secondary" href="?page=admin-account&amp;id=<?= $case['subject_id'] ?>&amp;case=<?= $case['id'] ?>">Manage account</a>
            <?php if ($case['product_id']): ?><a class="button secondary" href="?page=admin-listing&amp;id=<?= $case['product_id'] ?>&amp;case=<?= $case['id'] ?>">View listing</a><?php endif ?>
            <?php if ($case['request_id']): ?><a class="button secondary" href="?page=requests&amp;id=<?= $case['request_id'] ?>">View request</a><?php endif ?>
            <?php if ($case['review_id']): ?><a class="button secondary" href="?page=admin-review&amp;id=<?= $case['review_id'] ?>&amp;case=<?= $case['id'] ?>">View review</a><?php endif ?>
        </div>
        <?php if ($case['state'] !== 'open'): ?>
            <h2 class="moderation-block">Outcome</h2>
            <p><?= nl2br(escape($case['resolution'])) ?></p>
            <small><?= escape($case['reviewer']) ?> · <?= moderationDate($case['reviewed_at']) ?></small>
        <?php elseif (!caseHasConflict($case, $user['id'])): ?>
            <form method="post" class="stack moderation-block">
                <?= csrfField() ?><input type="hidden" name="action" value="review-case">
                <label>Outcome
                    <select name="decision" required><option value="">Choose an outcome</option><?= options($outcomes, post('decision')) ?></select>
                </label>
                <label>Reply for the person who submitted this case
                    <textarea name="resolution" maxlength="500" rows="4" required><?= escape(post('resolution')) ?></textarea>
                </label>
                <?php if ($case['kind'] === 'appeal'): ?><small>Reversing an appeal restores the item, review, account access or farmer verification. The account holder receives your reply.</small><?php endif ?>
                <button class="button">Close case</button>
            </form>
        <?php else: ?><p>Another administrator must review this case.</p><?php endif ?>
    </div>
</section>
