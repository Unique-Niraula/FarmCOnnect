<?php
$listings = query('SELECT p.*, c.active AS category_active FROM products p JOIN categories c ON c.id=p.category_id
                   WHERE p.farmer_id=? ORDER BY p.id DESC', [$user['id']])->fetchAll();
?>
<section class="wrap workspace inner">
    <div class="row-between page-title">
        <h1>My listings</h1>
        <a class="button" href="?page=edit"><?= icon('plus') ?>Add listing</a>
    </div>
    <?php if (!$listings): ?>
        <div class="empty"><?= icon('sprout') ?><h2>What would you like to sell?</h2><p>Add your first listing with a photo, price and available quantity.</p><a class="button" href="?page=edit">Add your first listing</a></div>
    <?php else: ?>
        <div class="list">
            <?php foreach ($listings as $listing):
                $state = match (true) {
                    (bool) $listing['hidden'] => 'Hidden by admin',
                    !$listing['category_active'] => 'Category paused',
                    !$listing['published'] => 'Paused',
                    (float) $listing['quantity'] <= 0 => 'Sold out',
                    default => 'Published',
                }; ?>
                <article class="record">
                    <div class="list-product">
                        <img src="<?= escape(photoUrl($listing['photo'])) ?>" alt="">
                        <div><h3><?= escape($listing['name']) ?></h3>
                            <p>Rs. <?= number($listing['price']) ?> / <?= $listing['unit'] ?> · <?= amount($listing['quantity'], $listing['unit']) ?> available</p>
                            <small><?= pickup($listing) ?></small>
                            <?php if ($listing['hidden']): ?><p><a class="text-link" href="?page=moderation-inbox">View moderation decision</a></p><?php endif ?>
                        </div>
                    </div>
                    <div class="actions">
                        <span class="status <?= $state === 'Published' ? 'accepted' : '' ?>"><?= $state ?></span>
                        <a class="button secondary" href="?page=edit&amp;id=<?= $listing['id'] ?>"><?= icon('pencil') ?>Edit</a>
                        <form method="post">
                            <?= csrfField() ?><input type="hidden" name="id" value="<?= $listing['id'] ?>"><input type="hidden" name="publish" value="<?= (int) !$listing['published'] ?>">
                            <button class="button secondary" name="action" value="publish"><?= $listing['published'] ? 'Pause' : 'Resume' ?></button>
                        </form>
                    </div>
                </article>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
