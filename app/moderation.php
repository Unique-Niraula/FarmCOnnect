<?php
declare(strict_types=1);

const MODERATION_ACTIONS = [
    'listing-hidden'=>'Listing hidden', 'listing-restored'=>'Listing restored',
    'listing-edited'=>'Listing corrected', 'review-hidden'=>'Review hidden', 'review-restored'=>'Review restored', 'account-suspended'=>'Account suspended',
    'account-restored'=>'Account restored', 'account-warned'=>'Account warning',
    'account-edited'=>'Profile corrected', 'verification-revoked'=>'Farmer verification revoked',
    'verification-restored'=>'Farmer verification restored',
    'farmer-approved'=>'Farmer application approved', 'farmer-changes'=>'Farmer application changes requested',
    'category-added'=>'Category added', 'category-paused'=>'Category paused', 'category-restored'=>'Category restored',
    'admin-granted'=>'Admin access granted', 'admin-revoked'=>'Admin access revoked',
    'marketplace-edited'=>'Marketplace copy updated',
];
const CASE_TYPES = ['listing'=>'Listing report', 'account'=>'Account report', 'request'=>'Purchase dispute', 'review'=>'Review report', 'appeal'=>'Appeal'];
const CASE_STATES = ['open'=>'Open', 'resolved'=>'Resolved', 'dismissed'=>'Dismissed'];
const REPORT_REASONS = [
    'listing' => ['misleading'=>'Misleading description or photos', 'unsafe'=>'Unsafe or prohibited item',
                  'spam'=>'Spam or duplicate listing', 'other'=>'Other listing issue'],
    'account' => ['fraud'=>'Fraud or impersonation', 'abuse'=>'Harassment or abusive conduct',
                  'spam'=>'Spam', 'other'=>'Other account issue'],
    'review' => ['abuse'=>'Abusive or private content', 'spam'=>'Spam or irrelevant content', 'other'=>'Other review issue'],
    'request' => ['pickup'=>'Pickup or fulfilment problem', 'agreement'=>'Price, quantity or product dispute',
                  'fraud'=>'Suspected fraud', 'other'=>'Other purchase issue'],
];

function recordModeration(string $action, string $reason, ?int $subject = null, ?int $product = null,
                          ?int $category = null, array $changes = [], ?int $review = null): void
{
    global $user;
    query('INSERT INTO moderation_actions (actor_id, subject_id, product_id, category_id, review_id, action, reason, changes)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
          [$user['id'], $subject, $product, $category, $review, $action, $reason,
           $changes ? json_encode($changes, JSON_THROW_ON_ERROR) : null]);
}

function reportTarget(): ?array
{
    global $user;
    $id = (int) get('id');
    $source = get('source');
    if ($source === 'listing') {
        $item = row('SELECT p.id, p.name, p.description, p.farmer_id, p.photo, p.price, p.unit, f.name AS farmer, c.name AS category'
                    . CATALOG . 'WHERE p.id=? AND ' . AVAILABLE, [$id]);
        if (!$item || $item['farmer_id'] === $user['id']) {
            return null;
        }
        return ['kinds'=>['listing','account'], 'label'=>$item['name'] . ' · ' . $item['farmer'], 'subject'=>$item['farmer_id'],
                'product'=>$id, 'request'=>null, 'back'=>'?page=product&id=' . $id, 'evidence'=>[
                    'Title'=>$item['name'], 'Description'=>$item['description'], 'Category'=>$item['category'],
                    'Listed price'=>'Rs. ' . number($item['price']) . ' / ' . $item['unit'], 'Photo'=>$item['photo'],
                ]];
    }
    if ($source === 'farm') {
        $farm = publicFarm($id);
        if (!$farm || $farm['id'] === $user['id']) {
            return null;
        }
        return ['kinds'=>['account'], 'label'=>$farm['name'], 'subject'=>$farm['id'],
                'product'=>null, 'request'=>null, 'back'=>'?page=farm&id=' . $id,
                'evidence'=>['Farm profile'=>$farm['name'], 'District'=>$farm['district']]];
    }
    if ($source === 'request') {
        $request = row('SELECT r.id, r.buyer_id, r.product_id, r.product_name, p.farmer_id,
                               r.status, r.quantity, r.unit, r.unit_price, r.counter_price
                        FROM purchase_requests r JOIN products p ON p.id=r.product_id
                        WHERE r.id=? AND (r.buyer_id=? OR p.farmer_id=?)', [$id, $user['id'], $user['id']]);
        if (!$request) {
            return null;
        }
        return ['kinds'=>['request','account'], 'label'=>'Request #' . $id . ' · ' . $request['product_name'],
                'subject'=>$request['buyer_id'] === $user['id'] ? $request['farmer_id'] : $request['buyer_id'],
                'product'=>$request['product_id'], 'request'=>$id, 'back'=>'?page=requests', 'evidence'=>[
                    'Request status'=>ucfirst($request['status']), 'Quantity'=>amount($request['quantity'], $request['unit']),
                    'Buyer or agreed price'=>'Rs. ' . number($request['unit_price']) . ' / ' . $request['unit'],
                    'Counteroffer'=>$request['counter_price'] === null ? '' : 'Rs. ' . number($request['counter_price']),
                ]];
    }
    if ($source === 'review') {
        $review = listingReview($id);
        if (!$review || $review['hidden'] || $review['buyer_id'] === $user['id']) {
            return null;
        }
        $visible = row('SELECT p.id' . CATALOG . 'WHERE p.id=? AND ' . AVAILABLE, [$review['product_id']]);
        if (!$visible && $review['farmer_id'] !== $user['id']) {
            return null;
        }
        return ['kinds'=>['review'], 'label'=>'Review of ' . $review['product'], 'subject'=>$review['buyer_id'],
                'product'=>$review['product_id'], 'request'=>null, 'review'=>$id,
                'back'=>$visible ? '?page=product&id=' . $review['product_id'] . '#reviews' : '?page=listings',
                'evidence'=>['Rating'=>$review['rating'] . ' / 5', 'Review'=>$review['body']]];
    }
    if ($source === 'conversation') {
        $customerId = (int) get('customer');
        $thread = listingConversation($id, $customerId);
        if (!$thread || !$thread['has_history']) {
            return null;
        }
        return ['kinds'=>['account'], 'label'=>'Conversation with ' . $thread['subtitle'], 'subject'=>$thread['other'],
                'product'=>$id, 'request'=>null, 'back'=>conversationUrl($id, $customerId), 'evidence'=>null];
    }
    return null;
}

function submitModerationReport(): never
{
    global $user;
    requireRole('buyer', 'farmer');
    $kind = post('kind');
    $reason = post('reason');
    $details = requireText('details', 'what happened', 1000);
    transaction(function () use ($user, $kind, $reason, $details) {
        // Lock the reporter so retries cannot create two open reports for the same issue.
        $account = row('SELECT active FROM users WHERE id=? FOR UPDATE', [$user['id']]);
        $target = $account['active'] ? reportTarget() : null;
        if (!$target || !in_array($kind, $target['kinds'], true) || !isset(REPORT_REASONS[$kind][$reason])) {
            throw new DomainException('Choose a valid report reason for this item.');
        }
        [$column, $value] = match ($kind) {
            'listing' => ['product_id', $target['product']],
            'request' => ['request_id', $target['request']],
            'review' => ['review_id', $target['review']],
            'account' => ['subject_id', $target['subject']],
        };
        if (row("SELECT id FROM moderation_cases WHERE reporter_id=? AND kind=? AND state='open' AND $column=?",
                [$user['id'], $kind, $value])) {
            throw new DomainException('You already have an open report for this issue.');
        }
        query('INSERT INTO moderation_cases (reporter_id, subject_id, product_id, request_id, review_id, kind, reason, details, evidence)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
              [$user['id'], $target['subject'], $target['product'], $target['request'], $target['review'] ?? null,
               $kind, $reason, $details,
               $target['evidence'] === null ? null : json_encode($target['evidence'], JSON_THROW_ON_ERROR)]);
    });
    redirect('?page=moderation-inbox', 'Report sent to FarmConnect.');
}

function appealable(array $action, bool $lock = false): bool
{
    $current = $lock ? ' FOR UPDATE' : '';
    return match ($action['action']) {
        'account-suspended' => !row('SELECT active FROM users WHERE id=?' . $current, [$action['subject_id']])['active']
            && !row("SELECT id FROM moderation_actions WHERE subject_id=? AND action='account-suspended' AND id>? LIMIT 1" . $current,
                     [$action['subject_id'], $action['id']]),
        'verification-revoked' => !row('SELECT verified FROM users WHERE id=?' . $current, [$action['subject_id']])['verified']
            && !row("SELECT id FROM moderation_actions WHERE subject_id=? AND action='verification-revoked' AND id>? LIMIT 1" . $current,
                     [$action['subject_id'], $action['id']]),
        'listing-hidden' => row('SELECT hidden FROM products WHERE id=?' . $current, [$action['product_id']])['hidden']
            && !row("SELECT id FROM moderation_actions WHERE product_id=? AND action='listing-hidden' AND id>? LIMIT 1" . $current,
                     [$action['product_id'], $action['id']]),
        'review-hidden' => row('SELECT hidden FROM listing_reviews WHERE id=?' . $current, [$action['review_id']])['hidden']
            && !row("SELECT id FROM moderation_actions WHERE review_id=? AND action='review-hidden' AND id>? LIMIT 1" . $current,
                     [$action['review_id'], $action['id']]),
        default => false,
    };
}

function submitModerationAppeal(): never
{
    global $user, $moderationOnly;
    $accountId = $user['id'] ?? $moderationOnly['id'] ?? null;
    if (!$accountId) {
        throw new DomainException('Sign in to request a review.');
    }
    $details = requireText('details', 'why the decision should be reviewed', 1000);
    transaction(function () use ($accountId, $details) {
        row('SELECT id FROM users WHERE id=? FOR UPDATE', [$accountId]);
        $action = row('SELECT * FROM moderation_actions WHERE id=? AND subject_id=?', [(int) post('decision_id'), $accountId]);
        if (!$action || !appealable($action, true)) {
            throw new DomainException('This decision is unavailable for appeal.');
        }
        if (row('SELECT id FROM moderation_cases WHERE action_id=?', [$action['id']])) {
            throw new DomainException('You have already appealed this decision.');
        }
        query("INSERT INTO moderation_cases (reporter_id, subject_id, product_id, action_id, review_id, kind, reason, details)
               VALUES (?, ?, ?, ?, ?, 'appeal', 'review', ?)",
              [$accountId, $accountId, $action['product_id'], $action['id'], $action['review_id'], $details]);
    });
    redirect('?page=moderation-inbox', 'Appeal sent to FarmConnect.');
}

function loadModerationCase(int $id): ?array
{
    return row('SELECT m.*, r.name AS reporter, u.name AS subject, p.name AS product, a.name AS reviewer,
                       d.action AS appealed_action, d.reason AS appealed_reason, p.farmer_id
                FROM moderation_cases m JOIN users r ON r.id=m.reporter_id JOIN users u ON u.id=m.subject_id
                LEFT JOIN products p ON p.id=m.product_id LEFT JOIN users a ON a.id=m.reviewer_id
                LEFT JOIN moderation_actions d ON d.id=m.action_id WHERE m.id=?', [$id]);
}

function caseHasConflict(array $case, int $adminId): bool
{
    return in_array($adminId, [$case['reporter_id'], $case['subject_id']], true)
        || ($case['review_id'] !== null && $case['farmer_id'] === $adminId);
}

function decideModerationCase(int $id): never
{
    global $user;
    requireRole('admin');
    $decision = post('decision');
    if (!in_array($decision, ['resolved','dismissed','overturn'], true)) {
        throw new DomainException('Choose a case outcome.');
    }
    $note = requireText('resolution', 'a reply for the person who submitted this case', 500);
    transaction(function () use ($user, $id, $decision, $note) {
        $case = row('SELECT * FROM moderation_cases WHERE id=? FOR UPDATE', [$id]);
        if ($case && $case['review_id'] !== null) {
            $case['farmer_id'] = row('SELECT farmer_id FROM products WHERE id=?', [$case['product_id']])['farmer_id'];
        }
        if (!$case || $case['state'] !== 'open' || caseHasConflict($case, $user['id'])) {
            throw new DomainException('This case is already closed or needs another administrator.');
        }
        if ($decision === 'overturn') {
            if ($case['kind'] !== 'appeal') {
                throw new DomainException('Choose the outcome for this report.');
            }
            overturnModerationDecision($case, $note);
        }
        $state = $decision === 'overturn' ? 'resolved' : $decision;
        $updated = query("UPDATE moderation_cases SET state=?, resolution=?, reviewer_id=?, reviewed_at=CURRENT_TIMESTAMP
                          WHERE id=? AND state='open'", [$state, $note, $user['id'], $id]);
        if (!$updated->rowCount()) {
            throw new DomainException('Another administrator already closed this case.');
        }
    });
    redirect('?page=admin-case&id=' . $id, 'Case updated.');
}

function overturnModerationDecision(array $case, string $reason): void
{
    global $user;
    $subject = $case['subject_id'];
    row('SELECT id FROM users WHERE id=? FOR UPDATE', [$subject]);
    $action = row('SELECT * FROM moderation_actions WHERE id=? FOR UPDATE', [$case['action_id']]);
    if (!$action || !appealable($action, true)) {
        throw new DomainException('This decision no longer applies. Record the outcome without reversing it.');
    }
    $product = $action['product_id'];
    $restoration = match ($action['action']) {
        'listing-hidden' => 'listing-restored',
        'account-suspended' => 'account-restored',
        'verification-revoked' => 'verification-restored',
        'review-hidden' => 'review-restored',
    };
    if ($restoration === 'listing-restored') {
        query('UPDATE products SET hidden=0, revision=revision+1 WHERE id=?', [$product]);
    } elseif ($restoration === 'review-restored') {
        query('UPDATE listing_reviews SET hidden=0, revision=revision+1 WHERE id=?', [$action['review_id']]);
    } elseif ($restoration === 'account-restored') {
        query('UPDATE users SET active=1 WHERE id=?', [$subject]);
    } else {
        $application = latestApplication($subject);
        if (($application['decision'] ?? '') === 'pending') {
            query("UPDATE farmer_applications SET decision='approved', review_note=?, reviewed_by=?, reviewed_at=CURRENT_TIMESTAMP
                   WHERE id=?", [$reason, $user['id'], $application['id']]);
        }
        query('UPDATE users SET verified=1 WHERE id=?', [$subject]);
    }
    recordModeration($restoration, $reason, $subject, $product, review: $action['review_id']);
}

function moderationDate(string $utc): string
{
    return date('j M Y, g:i a', strtotime($utc . ' UTC'));
}
