<section class="wrap inner">
    <a class="back" href="./#produce"><?= icon('arrow-left') ?>Marketplace</a>
    <div class="product-detail">
        <div class="product-pic">
            <img src="<?= escape(photoUrl($product['photo'])) ?>" alt="<?= escape($product['name']) ?>">
            <?php require ROOT . '/views/favorite.php' ?>
        </div>
        <div class="detail-body">
            <span class="eyeline"><?= escape($product['category']) ?></span>
            <h1><?= escape($product['name']) ?></h1>
            <?php if ($product['local_name']): ?><p class="alias"><?= escape($product['local_name']) ?></p><?php endif ?>
            <div class="detail-price">
                <div><?= price($product['price'], $product['unit']) ?></div>
                <?php if (!$product['species']): ?>
                    <a class="text-link price-link" href="?page=prices" target="_blank" rel="noopener"><?= icon('chart-no-axes-combined') ?> Market prices <?= icon('external-link') ?></a>
                <?php endif ?>
            </div>
            <div class="farmer">
                <span><?= icon('user') ?><a class="text-link" href="?page=farm&amp;id=<?= $product['farmer_id'] ?>"><?= escape($product['farmer']) ?></a> <span title="Verified farmer" aria-label="Verified farmer"><?= icon('badge-check') ?></span></span>
                <span><?= icon('map-pin') ?><?= pickup($product) ?></span>
            </div>
            <?php if ($product['species']): ?>
                <p class="animal-info"><?= icon('paw-print') ?> <?= escape(implode(' · ', array_filter([$product['species'], $product['breed'], $product['animal_age']]))) ?></p>
            <?php endif ?>
            <p class="description"><?= nl2br(escape($product['description'])) ?></p>
            <strong class="stock"><?= amount($product['quantity'], $product['unit']) ?> available</strong>
            <?php if ($role === 'visitor'): ?>
                <div class="stack action-area">
                    <a class="button" href="?page=login&amp;product=<?= $id ?>">Log in to request or chat <?= icon('arrow-right') ?></a>
                    <p>New to FarmConnect? <a class="text-link" href="?page=register&amp;product=<?= $id ?>">Create a buyer account</a></p>
                </div>
            <?php elseif ($user['id'] === $product['farmer_id'] && $role === 'farmer'): ?>
                <div class="action-area"><a class="button" href="?page=edit&amp;id=<?= $id ?>">Edit listing</a></div>
            <?php elseif (($role === 'buyer' && $user['id'] === $product['farmer_id']) || $role === 'farmer'): ?>
                <div class="action-area">
                    <p><?= $role === 'buyer' ? 'This is your listing.' : 'Use buyer mode to make an offer or chat with this farmer.' ?></p>
                    <?php require ROOT . '/views/switch.php' ?>
                </div>
            <?php elseif ($role === 'buyer'):
                $pending = row("SELECT id FROM purchase_requests WHERE buyer_id=? AND product_id=? AND status IN ('pending','countered')", [$user['id'], $id]); ?>
                <?php if ($pending): ?>
                    <div class="action-area"><a class="button" href="?page=requests">View open request <?= icon('arrow-right') ?></a></div>
                <?php else:
                    $decimal = in_array($product['unit'], ['kg','litre']);
                    $step = $decimal ? '0.01' : '1'; ?>
                    <form method="post" class="stack action-area">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <input type="hidden" name="revision" value="<?= $product['revision'] ?>">
                        <div class="pair quantity-row">
                            <label>Quantity (<?= escape($product['unit']) ?>)
                                <input type="number" name="quantity" min="<?= $step ?>" step="<?= $step ?>" max="<?= $product['quantity'] ?>" required
                                     data-price="<?= $product['price'] ?>" value="<?= escape(post('quantity', (string) min(1, $product['quantity']))) ?>">
                            </label>
                            <div>Estimated total<output id="total"></output></div>
                        </div>
                        <label>Your offer per <?= escape($product['unit']) ?> (Rs., optional)
                            <input type="number" name="offer" step=".01" min=".01" max="99999999.99" placeholder="Listed price · Rs. <?= number($product['price']) ?>" value="<?= escape(post('offer')) ?>">
                        </label>
                        <label>Note for the farmer (optional)<textarea rows="2" name="note" maxlength="500" placeholder="When would you like to collect it?"><?= escape(post('note')) ?></textarea></label>
                        <button name="action" value="request" class="button">Send purchase request <?= icon('arrow-right') ?></button>
                        <small>Once accepted, you and the farmer can see each other’s phone numbers to arrange collection.</small>
                    </form>
                <?php endif ?>
                <a class="button secondary chat-link" href="?page=messages&amp;product=<?= $id ?>"><?= icon('messages-square') ?>Chat with farmer</a>
            <?php endif ?>
            <?php if (in_array($role, ['buyer','farmer'], true) && $user['id'] !== $product['farmer_id']): ?>
                <p class="moderation-block"><a class="text-link" href="?page=report&amp;source=listing&amp;id=<?= $id ?>">Report this listing or seller</a></p>
            <?php endif ?>
        </div>
    </div>
    <?php $ratings = reviewSummary('product', $product['id']); ?>
    <section id="reviews" class="listing-reviews" aria-labelledby="reviews-title">
        <div class="row-between page-title">
            <h2 id="reviews-title">Buyer reviews</h2>
            <?php if ($ratings['total']): ?>
                <span class="status accepted"><?= number_format((float) $ratings['average'], 1) ?> / 5 · <?= $ratings['total'] ?> <?= $ratings['total'] === 1 ? 'review' : 'reviews' ?></span>
            <?php endif ?>
        </div>
        <div class="list">
            <?php foreach (productReviews($product['id']) as $review): ?>
                <article class="record">
                    <div>
                        <small><?= escape($review['buyer']) ?> · <?= moderationDate($review['created_at']) ?></small>
                        <h3><?= $review['rating'] ?> / 5</h3>
                        <?php if ($review['body'] !== ''): ?><p><?= nl2br(escape($review['body'])) ?></p><?php endif ?>
                    </div>
                    <?php if (in_array($role, ['buyer','farmer'], true) && $user['id'] !== $review['buyer_id']): ?>
                        <a class="text-link" href="?page=report&amp;source=review&amp;id=<?= $review['id'] ?>">Report review</a>
                    <?php endif ?>
                </article>
            <?php endforeach ?>
            <?php if (!$ratings['total']): ?><p class="record">No reviews yet.</p><?php endif ?>
        </div>
    </section>
</section>
