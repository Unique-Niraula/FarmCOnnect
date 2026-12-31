<?php
$term = adminSearchTerm();
$state = get('state');
$before = (int) get('before');
$where = ["(p.name LIKE ? ESCAPE '!' OR b.name LIKE ? ESCAPE '!')"];
$params = [$term, $term];
if (in_array($state, ['visible', 'hidden'], true)) {
    $where[] = 'v.hidden=?';
    $params[] = (int) ($state === 'hidden');
}
if ($before > 0) {
    $where[] = 'v.id<?';
    $params[] = $before;
}
$reviews = query('SELECT v.id, v.rating, v.hidden, v.created_at, p.name AS product, b.name AS buyer' .
                 REVIEW_CONTEXT . 'WHERE ' . implode(' AND ', $where) . ' ORDER BY v.id DESC LIMIT 51', $params)->fetchAll();
adminFilter([''=>'All reviews', 'visible'=>'Public reviews', 'hidden'=>'Hidden by admin']);
?>
<div class="list">
    <?php foreach (array_slice($reviews, 0, 50) as $listingReview): ?>
        <article class="record">
            <div>
                <h3><?= escape($listingReview['product']) ?> · <?= $listingReview['rating'] ?> / 5</h3>
                <p><?= escape($listingReview['buyer']) ?> · <?= moderationDate($listingReview['created_at']) ?></p>
            </div>
            <div class="actions">
                <span class="status <?= $listingReview['hidden'] ? 'declined' : 'accepted' ?>"><?= $listingReview['hidden'] ? 'Hidden by admin' : 'Public review' ?></span>
                <a class="button secondary" href="?page=admin-review&amp;id=<?= $listingReview['id'] ?>">View review</a>
            </div>
        </article>
    <?php endforeach ?>
    <?php if (!$reviews): ?><p class="record">No matching reviews.</p><?php endif ?>
</div>
<?php if (count($reviews) > 50): ?>
    <a class="text-link moderation-block" href="?<?= escape(http_build_query(['page'=>'admin','tab'=>'reviews','q'=>get('q'),'state'=>$state,'before'=>$reviews[49]['id']])) ?>">Older reviews <?= icon('arrow-right') ?></a>
<?php endif ?>
