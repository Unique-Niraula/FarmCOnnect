<?php
$where = [];
$params = [];
if ($role !== 'admin') {
    $where[] = $role === 'buyer' ? 'r.buyer_id = ?' : 'p.farmer_id = ?';
    $params[] = $user['id'];
}
$requestId = (int) get('id');
if ($requestId > 0) {
    $where[] = 'r.id = ?';
    $params[] = $requestId;
}
if (in_array(get('status'), STATUSES, true)) {
    $where[] = 'r.status = ?';
    $params[] = get('status');
}
$sql = 'SELECT r.*, p.photo, p.quantity AS stock, f.name AS farmer, b.name AS buyer, b.phone AS buyer_phone, f.phone AS farmer_phone,
               v.id AS review_id, v.hidden AS review_hidden, v.rating AS review_rating,
               r.quantity * COALESCE(r.counter_price, r.unit_price) AS total FROM purchase_requests r
        JOIN products p ON p.id=r.product_id JOIN users b ON b.id=r.buyer_id JOIN users f ON f.id=p.farmer_id
        LEFT JOIN listing_reviews v ON v.request_id=r.id';
$requests = query($sql . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY r.updated_at DESC, r.id DESC', $params)->fetchAll();
?>
<section class="wrap inner workspace">
    <div class="row-between page-title">
        <h1><?= match ($role) { 'buyer'=>'My requests','farmer'=>'Incoming requests',default=>'Purchase requests' } ?></h1>
        <?php if ($requestId > 0): ?>
            <a class="text-link" href="?page=requests">Show all requests</a>
        <?php else: ?>
        <form class="inline-select" method="get">
            <input type="hidden" name="page" value="requests">
            <select name="status" aria-label="Request status" data-submit>
                <option value="">All statuses</option>
                <?= options(array_combine(STATUSES, array_map('ucfirst', STATUSES)), get('status')) ?>
            </select>
            <noscript><button>Filter</button></noscript>
        </form>
        <?php endif ?>
    </div>
    <?php if (!$requests): ?>
        <div class="empty">
            <?= icon('inbox') ?><h2><?= get('status') ? 'No matching requests' : 'No requests yet' ?></h2>
            <?php if (get('status')): ?><p><a class="text-link" href="?page=requests">Show all requests</a></p>
            <?php elseif ($role === 'buyer'): ?><p>Open a listing and choose how much you need.</p><a class="button" href="./">Browse produce</a>
            <?php elseif ($role === 'farmer'): ?><p>Requests from buyers will appear here.</p><a class="text-link" href="?page=listings">Manage my listings</a><?php endif ?>
        </div>
    <?php endif ?>
    <div class="request-list">
        <?php foreach ($requests as $request):
            $state = $request['status'];
            $other = $role === 'buyer' ? 'farmer' : 'buyer';
            $date = new DateTimeImmutable($request['created_at'], new DateTimeZone('UTC'));
        ?>
            <article class="paper request">
                <div class="row-between">
                    <small>Request #<?= $request['id'] ?> · <?= $date->setTimezone(new DateTimeZone('Asia/Kathmandu'))->format('j M Y, g:i a') ?></small>
                    <span class="status <?= $state ?>"><?= ucfirst($state) ?></span>
                </div>
                <div class="list-product">
                    <img src="<?= escape(photoUrl($request['photo'])) ?>" alt="">
                    <div>
                        <h3><?= escape($request['product_name']) ?></h3>
                        <p><?= amount($request['quantity'], $request['unit']) ?> × Rs. <?= number($request['counter_price'] ?? $request['unit_price']) ?> · <strong>Rs. <?= number($request['total']) ?></strong></p>
                        <?php if ($request['listed_price'] && $request['listed_price'] != ($request['counter_price'] ?? $request['unit_price'])): ?>
                            <small>Listed at Rs. <?= number($request['listed_price']) ?> / <?= escape($request['unit']) ?></small><br>
                        <?php endif ?>
                        <?php if ($state === 'countered'): ?>
                            <p>Buyer offered Rs. <?= number($request['unit_price']) ?> · Farmer asks Rs. <?= number($request['counter_price']) ?> per <?= escape($request['unit']) ?></p>
                        <?php endif ?>
                        <small><?= pickup($request) ?></small>
                    </div>
                </div>
                <p><?= $role === 'admin' ? escape($request['buyer']) . ' requested from ' . escape($request['farmer']) : ucfirst($other) . ' · ' . escape($request[$other]) ?></p>
                <?php if ($request['note'] !== ''): ?><blockquote><?= nl2br(escape($request['note'])) ?></blockquote><?php endif ?>
                <?php if ($role !== 'admin' && in_array($state, ['accepted','completed'], true)): ?>
                    <a class="text-link" href="tel:<?= escape($request[$other . '_phone']) ?>"><?= icon('phone') ?> <?= escape($request[$other . '_phone']) ?></a>
                <?php endif ?>
                <?php if ($role !== 'admin'): ?>
                    <div class="actions">
                        <a class="text-link" href="?page=messages&amp;product=<?= $request['product_id'] ?>&amp;customer=<?= $request['buyer_id'] ?>"><?= icon('messages-square') ?> Chat with <?= $other ?></a>
                        <a class="text-link" href="?page=report&amp;source=request&amp;id=<?= $request['id'] ?>">Report an issue</a>
                    </div>
                <?php endif ?>
                <?php if ($state === 'completed' && $role === 'buyer'): ?>
                    <?php if ($request['review_id']): ?>
                        <small><?= $request['review_hidden'] ? 'Review hidden by admin.' : 'Your review · ' . $request['review_rating'] . ' / 5' ?></small>
                        <?php if ($request['review_hidden']): ?><a class="text-link" href="?page=moderation-inbox">View moderation decision</a><?php endif ?>
                    <?php else: ?>
                        <a class="text-link" href="?page=leave-review&amp;id=<?= $request['id'] ?>">Leave a review</a>
                    <?php endif ?>
                <?php elseif ($state === 'completed' && $role === 'farmer' && $request['review_id'] && !$request['review_hidden']): ?>
                    <a class="text-link" href="?page=report&amp;source=review&amp;id=<?= $request['review_id'] ?>">Report buyer review</a>
                <?php endif ?>
                <?php if ($role === 'farmer' && in_array($state, ['pending','countered'], true)): ?>
                    <small>Current stock · <?= amount($request['stock'], $request['unit']) ?></small>
                <?php endif ?>
                <?php if ($role !== 'admin' && (in_array($state, ['pending','countered'], true) || ($role === 'farmer' && $state === 'accepted'))): ?>
                    <form class="actions" method="post">
                        <?= csrfField() ?><input type="hidden" name="action" value="decision"><input type="hidden" name="id" value="<?= $request['id'] ?>">
                        <?php if ($role === 'buyer'): ?>
                            <?php if ($state === 'countered'): ?>
                                <button class="button" name="status" value="accepted">Accept counteroffer</button>
                            <?php endif ?>
                            <button class="button secondary" name="status" value="cancelled">Cancel request</button>
                        <?php elseif ($state === 'pending'): ?>
                            <button class="button" name="status" value="accepted"><?= icon('check') ?>Accept</button>
                            <button class="button secondary" name="status" value="declined">Decline</button>
                        <?php elseif ($state === 'countered'): ?>
                            <button class="button secondary" name="status" value="declined">Withdraw counteroffer</button>
                        <?php else: ?>
                            <button class="button" name="status" value="completed">Mark collected</button>
                        <?php endif ?>
                    </form>
                    <?php if ($role === 'farmer' && $state === 'pending'): ?>
                        <details class="counter"><summary class="text-link">Suggest a different price</summary>
                            <form method="post" class="stack">
                                <?= csrfField() ?><input type="hidden" name="action" value="decision"><input type="hidden" name="id" value="<?= $request['id'] ?>">
                                <label>Price per <?= escape($request['unit']) ?> (Rs.)<input required type="number" name="counter_price" step=".01" min=".01" max="99999999.99"></label>
                                <button class="button" name="status" value="countered">Send counteroffer</button>
                            </form>
                        </details>
                    <?php endif ?>
                <?php endif ?>
            </article>
        <?php endforeach ?>
    </div>
</section>
