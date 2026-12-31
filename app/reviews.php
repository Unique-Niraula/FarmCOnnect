<?php
declare(strict_types=1);

const REVIEW_CONTEXT = ' FROM listing_reviews v JOIN purchase_requests r ON r.id=v.request_id
                         JOIN products p ON p.id=r.product_id JOIN users b ON b.id=r.buyer_id ';

function listingReview(int $id): ?array
{
    return row('SELECT v.*, r.buyer_id, r.product_id, p.farmer_id, p.name AS product, b.name AS buyer'
                . REVIEW_CONTEXT . 'WHERE v.id=?', [$id]);
}

function reviewPurchase(int $id): ?array
{
    global $user;
    return row("SELECT r.* FROM purchase_requests r WHERE r.id=? AND r.buyer_id=? AND r.status='completed'",
               [$id, $user['id']]);
}

function submitListingReview(int $id): never
{
    requireRole('buyer');
    $request = reviewPurchase($id);
    if (!$request) {
        throw new DomainException('Only the buyer can review a collected purchase.');
    }
    $rating = post('rating');
    if (!in_array($rating, ['1','2','3','4','5'], true)) {
        throw new DomainException('Choose a rating from one to five stars.');
    }
    $body = requireText('body', 'your public review', 1000, true);
    try {
        query('INSERT INTO listing_reviews (request_id, rating, body) VALUES (?,?,?)', [$id, (int) $rating, $body]);
    } catch (PDOException $error) {
        if (($error->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('This purchase already has a review.');
        }
        throw $error;
    }
    redirect('?page=requests&id=' . $id, 'Review posted.');
}

function productReviews(int $product): array
{
    return query('SELECT v.*, r.buyer_id, b.name AS buyer' . REVIEW_CONTEXT .
                 'WHERE r.product_id=? AND v.hidden=0 ORDER BY v.id DESC LIMIT 10', [$product])->fetchAll();
}

function reviewSummary(string $scope, int $id): array
{
    return row('SELECT COUNT(*) AS total, AVG(v.rating) AS average' . REVIEW_CONTEXT .
               ($scope === 'farm' ? 'WHERE p.farmer_id=?' : 'WHERE r.product_id=?') . ' AND v.hidden=0', [$id]);
}

function moderateReview(int $id, string $reason): void
{
    global $user;
    transaction(function () use ($user, $id, $reason) {
        $owner = row('SELECT r.buyer_id FROM listing_reviews v JOIN purchase_requests r ON r.id=v.request_id WHERE v.id=?', [$id]);
        if (!$owner) {
            throw new DomainException('This review is unavailable.');
        }
        row('SELECT id FROM users WHERE id=? FOR UPDATE', [$owner['buyer_id']]);
        $review = listingReview($id);
        if (!$review || in_array($user['id'], [$review['buyer_id'], $review['farmer_id']], true)
            || (string) $review['revision'] !== post('revision')) {
            throw new DomainException('This review changed or needs another administrator.');
        }
        $hidden = post('value');
        if (!in_array($hidden, ['0','1'], true) || (bool) $hidden === (bool) $review['hidden']) {
            throw new DomainException('Review visibility has changed.');
        }
        $updated = query('UPDATE listing_reviews SET hidden=?, revision=revision+1 WHERE id=? AND revision=?',
                         [(int) $hidden, $id, $review['revision']]);
        if (!$updated->rowCount()) {
            throw new DomainException('Review visibility has changed.');
        }
        recordModeration($hidden === '1' ? 'review-hidden' : 'review-restored', $reason,
                         $review['buyer_id'], $review['product_id'], review: $id);
    });
}
