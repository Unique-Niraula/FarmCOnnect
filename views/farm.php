<?php
$items = query('SELECT p.*' . CATALOG . 'WHERE p.farmer_id=? AND ' . AVAILABLE . ' ORDER BY p.id DESC', [$id])->fetchAll();
$ratings = reviewSummary('farm', $id);
?>
<section class="wrap inner farm-profile">
    <a class="back" href="?page=market#produce"><?= icon('arrow-left') ?>Marketplace</a>
    <div class="paper">
        <div class="actions">
            <span class="status accepted"><?= icon('badge-check') ?> Verified farmer</span>
            <?php if ($ratings['total']): ?>
                <span class="status"><?= number_format((float) $ratings['average'], 1) ?> / 5 · <?= $ratings['total'] ?> <?= $ratings['total'] === 1 ? 'review' : 'reviews' ?></span>
            <?php endif ?>
        </div>
        <h1><?= escape($farm['name']) ?></h1>
        <p><?= icon('map-pin') ?> <?= escape($farm['district']) ?></p>
        <?php if (in_array($role, ['buyer','farmer'], true) && $user['id'] !== $id): ?>
            <p><a class="text-link" href="?page=report&amp;source=farm&amp;id=<?= $id ?>">Report this farm account</a></p>
        <?php endif ?>
    </div>
    <h2 class="moderation-block">Available from this farm</h2>
    <?php if ($items): ?>
        <div class="product-grid">
            <?php foreach ($items as $index=>$product): ?>
                <?php require ROOT . '/views/product-card.php' ?>
            <?php endforeach ?>
        </div>
    <?php else: ?><p>No listings available at the moment.</p><?php endif ?>
</section>
