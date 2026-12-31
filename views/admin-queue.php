<?php
$state = get('state', 'open');
$kind = get('kind');
$where = [];
$params = [];
if (isset(CASE_STATES[$state])) {
    $where[] = 'm.state=?';
    $params[] = $state;
}
if (isset(CASE_TYPES[$kind])) {
    $where[] = 'm.kind=?';
    $params[] = $kind;
}
$before = (int) get('before');
if ($before > 0) {
    $where[] = 'm.id<?';
    $params[] = $before;
}
$cases = query('SELECT m.id, m.state, m.kind, m.reason, m.created_at, p.name AS product, u.name AS subject
                FROM moderation_cases m JOIN users u ON u.id=m.subject_id LEFT JOIN products p ON p.id=m.product_id'
                . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY m.id DESC LIMIT 51', $params)->fetchAll();
?>
<form class="actions admin-filter" method="get">
    <input type="hidden" name="page" value="admin"><input type="hidden" name="tab" value="queue">
    <label>Status <select name="state"><?= options(CASE_STATES + ['all'=>'All statuses'], $state) ?></select></label>
    <label>Type <select name="kind"><?= options([''=>'All types'] + CASE_TYPES, $kind) ?></select></label>
    <button class="button secondary">Filter</button>
    <a class="text-link" href="?page=admin&amp;tab=queue">Reset</a>
</form>
<div class="list">
    <?php foreach (array_slice($cases, 0, 50) as $case): ?>
        <article class="record">
            <div>
                <small>Case #<?= $case['id'] ?> · <?= moderationDate($case['created_at']) ?></small>
                <h3><?= CASE_TYPES[$case['kind']] ?> · <?= escape($case['kind'] === 'listing' ? $case['product'] : $case['subject']) ?></h3>
                <p><?= escape(REPORT_REASONS[$case['kind']][$case['reason']] ?? 'Review requested') ?></p>
            </div>
            <div class="actions">
                <span class="status <?= $case['state'] === 'open' ? 'pending' : 'accepted' ?>"><?= CASE_STATES[$case['state']] ?></span>
                <a class="button secondary" href="?page=admin-case&amp;id=<?= $case['id'] ?>">Open case</a>
            </div>
        </article>
    <?php endforeach ?>
    <?php if (!$cases): ?><p class="record">No cases match these filters.</p><?php endif ?>
</div>
<?php if (count($cases) > 50): ?>
    <a class="text-link moderation-block" href="?<?= escape(http_build_query(['page'=>'admin','tab'=>'queue','state'=>$state,'kind'=>$kind,'before'=>$cases[49]['id']])) ?>">Older cases <?= icon('arrow-right') ?></a>
<?php endif ?>
