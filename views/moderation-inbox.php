<?php
$accountId = $user['id'] ?? $moderationOnly['id'];
$notices = query("SELECT m.*, p.name AS product, r.id AS appeal_id
                  FROM moderation_actions m LEFT JOIN products p ON p.id=m.product_id
                  LEFT JOIN moderation_cases r ON r.action_id=m.id
                  WHERE m.subject_id=? AND m.action<>'farmer-approved' ORDER BY m.id DESC", [$accountId])->fetchAll();
$cases = query('SELECT m.id, m.kind, m.state, m.created_at, m.resolution, p.name AS product
                FROM moderation_cases m LEFT JOIN products p ON p.id=m.product_id
                WHERE m.reporter_id=? ORDER BY m.id DESC', [$accountId])->fetchAll();
?>
<section class="wrap workspace inner moderation-detail">
    <h1>Moderation inbox</h1>
    <?php if ($moderationOnly): ?>
        <div class="actions moderation-block">
            <p><?= $moderationOnly['active'] ? 'Sign in again to return to your account.' : 'Your account is suspended. You can read decisions and request a review here.' ?></p>
            <?php if ($moderationOnly['active']): ?><a class="text-link" href="?page=login">Log in</a><?php endif ?>
            <form method="post"><?= csrfField() ?><button class="button secondary" name="action" value="logout">Log out</button></form>
        </div>
    <?php endif ?>
    <h2 class="moderation-block">Decisions about your account, listings and reviews</h2>
    <div class="list">
        <?php foreach ($notices as $event): ?>
            <article class="record moderation-record">
                <div>
                    <small><?= moderationDate($event['created_at']) ?></small>
                    <h3><?= escape(MODERATION_ACTIONS[$event['action']]) ?><?= $event['product'] ? ' · ' . escape($event['product']) : '' ?></h3>
                    <p><?= nl2br(escape($event['reason'])) ?></p>
                    <?php if ($event['appeal_id']): ?><small>Appeal #<?= $event['appeal_id'] ?> submitted</small><?php endif ?>
                </div>
                <?php if (!$event['appeal_id'] && appealable($event)): ?>
                    <details class="moderation-form" <?= post('decision_id') === (string) $event['id'] ? 'open' : '' ?>>
                        <summary>Appeal this decision</summary>
                        <form class="stack" method="post">
                            <?= csrfField() ?><input type="hidden" name="action" value="appeal">
                            <input type="hidden" name="decision_id" value="<?= $event['id'] ?>">
                            <label>Why should FarmConnect review this decision?
                                <textarea maxlength="1000" rows="4" name="details" required><?= post('decision_id') === (string) $event['id'] ? escape(post('details')) : '' ?></textarea>
                            </label>
                            <button class="button secondary">Send appeal</button>
                        </form>
                    </details>
                <?php endif ?>
            </article>
        <?php endforeach ?>
        <?php if (!$notices): ?><p class="record">No moderation decisions yet.</p><?php endif ?>
    </div>
    <h2 class="moderation-block">Your reports and appeals</h2>
    <div class="list">
        <?php foreach ($cases as $case): ?>
            <article class="record">
                <div>
                    <small>Case #<?= $case['id'] ?> · <?= moderationDate($case['created_at']) ?></small>
                    <h3><?= CASE_TYPES[$case['kind']] ?><?= $case['product'] ? ' · ' . escape($case['product']) : '' ?></h3>
                    <?php if ($case['resolution'] !== null): ?><p><?= nl2br(escape($case['resolution'])) ?></p><?php endif ?>
                </div>
                <span class="status <?= $case['state'] === 'open' ? 'pending' : 'accepted' ?>"><?= CASE_STATES[$case['state']] ?></span>
            </article>
        <?php endforeach ?>
        <?php if (!$cases): ?><p class="record">No reports or appeals yet.</p><?php endif ?>
    </div>
</section>
