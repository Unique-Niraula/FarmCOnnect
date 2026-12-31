<article class="product-card">
    <div class="product-pic">
        <img src="<?= escape(photoUrl($product['photo'])) ?>" alt="" width="640" height="460" <?= $index >= 4 ? 'loading="lazy"' : '' ?>>
        <?php require ROOT . '/views/favorite.php' ?>
    </div>
    <div class="product-info">
        <h3><a href="?page=product&amp;id=<?= $product['id'] ?>"><?= escape($product['name']) ?></a></h3>
        <p class="place"><?= icon('map-pin') ?><?= pickup($product) ?></p>
        <div class="row-between card-cost">
            <div><?= price($product['price'], $product['unit']) ?></div>
            <small><?= amount($product['quantity'], $product['unit']) ?> left</small>
        </div>
    </div>
</article>
