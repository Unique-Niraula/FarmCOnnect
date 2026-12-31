<?php
$filter = get('event');
$before = (int) get('before');
$where = [];
$params = [];
if (isset(MODERATION_ACTIONS[$filter])) {
    $where[] = 'm.action=?';
    $params[] = $filter;
}
if ($before > 0) {
    $where[] = 'm.id<?';
    $params[] = $before;
}
$history = query('SELECT m.*, a.name AS actor, u.name AS subject, p.name AS product, c.name AS category
                  FROM moderation_actions m JOIN users a ON a.id=m.actor_id
                  LEFT JOIN users u ON u.id=m.subject_id LEFT JOIN products p ON p.id=m.product_id
                  LEFT JOIN categories c ON c.id=m.category_id'
                  . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY m.id DESC LIMIT 51', $params)->fetchAll();
?>
<form class="actions admin-filter" method="get">
    <input type="hidden" name="page" value="admin"><input type="hidden" name="tab" value="history">
    <label>Action <select name="event"><?= options([''=>'All actions'] + MODERATION_ACTIONS, $filter) ?></select></label>
    <button class="button secondary">Filter</button>
    <a class="text-link" href="?page=admin&amp;tab=history">Reset</a>
</form>
<div class="list">
    <?php foreach (array_slice($history, 0, 50) as $event): ?>
        <article class="record">
            <div>
                <small><?= moderationDate($event['created_at']) ?> · <?= escape($event['actor']) ?></small>
                <?php $targetName = $event['product'] ?? $event['subject'] ?? $event['category']; ?>
                <h3><?= escape(MODERATION_ACTIONS[$event['action']]) ?><?= $targetName ? ' · ' . escape($targetName) : '' ?></h3>
                <p><?= nl2br(escape($event['reason'])) ?></p>
                <?php if ($event['review_id']): ?>
                    <a class="text-link" href="?page=admin-review&amp;id=<?= $event['review_id'] ?>">View review</a>
                <?php endif ?>
                <?php if ($event['changes']): ?>
                    <details><summary>Before and after</summary>
                        <dl class="moderation-changes">
                            <?php foreach (json_decode($event['changes'], true) as $field=>$change): ?>
                                <dt><?= escape(ucfirst(str_replace('_', ' ', $field))) ?></dt>
                                <dd><small>Before</small> <?= nl2br(escape($change['before'])) ?></dd>
                                <dd><small>After</small> <?= nl2br(escape($change['after'])) ?></dd>
                            <?php endforeach ?>
                        </dl>
                    </details>
                <?php endif ?>
            </div>
        </article>
    <?php endforeach ?>
    <?php if (!$history): ?><p class="record">No matching actions.</p><?php endif ?>
</div>
<?php if (count($history) > 50): ?>
    <a class="text-link moderation-block" href="?<?= escape(http_build_query(['page'=>'admin','tab'=>'history','event'=>$filter,'before'=>$history[49]['id']])) ?>">Older actions <?= icon('arrow-right') ?></a>
<?php endif ?>
