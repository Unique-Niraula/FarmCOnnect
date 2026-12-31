<section class="wrap narrow inner moderation-detail">
    <a class="back" href="?page=requests&amp;id=<?= $id ?>"><?= icon('arrow-left') ?>Purchase request</a>
    <div class="paper">
        <h1>Review your purchase</h1>
        <p><?= escape($purchase['product_name']) ?> · Request #<?= $id ?></p>
        <?php if ($existingReview): ?>
            <p>You already reviewed this purchase.</p>
        <?php else: ?>
            <form class="stack moderation-block" method="post">
                <?= csrfField() ?><input type="hidden" name="action" value="listing-review">
                <label>Rating
                    <select name="rating" required>
                        <option value="">Choose a rating</option>
                        <?= options([5=>'5 stars',4=>'4 stars',3=>'3 stars',2=>'2 stars',1=>'1 star'], post('rating')) ?>
                    </select>
                </label>
                <label>Review (optional)
                    <textarea name="body" rows="5" maxlength="1000"><?= escape(post('body')) ?></textarea>
                </label>
                <small>Your name, rating and comments appear publicly. Share your experience with the product and pickup, and keep contact details private.</small>
                <button class="button">Post review</button>
            </form>
        <?php endif ?>
    </div>
</section>
