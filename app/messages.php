<?php
declare(strict_types=1);

// A listing chat belongs to one buyer and the listing's farmer.
// A null product identifies the customer's conversation with the support team.
function inboxScope(): array
{
    global $user, $role;
    if ($role === 'admin') {
        return ['m.product_id IS NULL AND m.customer_id<>?', [$user['id']]];
    }
    return match ($user['role']) {
        'buyer' => ['m.customer_id=?', [$user['id']]],
        'farmer' => ['(p.farmer_id=? OR m.customer_id=?)', [$user['id'], $user['id']]],
    };
}

function unreadMessages(): int
{
    global $user, $role;
    [$where, $params] = inboxScope();
    $incoming = $role === 'admin' ? 'm.sender_id=m.customer_id' : 'm.sender_id<>?';
    if ($role !== 'admin') {
        $params[] = $user['id'];
    }
    return (int) row("SELECT COUNT(*) AS total FROM messages m LEFT JOIN products p ON p.id=m.product_id
                      WHERE $where AND m.seen=0 AND $incoming", $params)['total'];
}

function conversations(): array
{
    [$where, $params] = inboxScope();
    return query("SELECT m.*, u.name AS customer, f.name AS farmer, p.name AS product, p.photo
                  FROM messages m JOIN users u ON u.id=m.customer_id
                  LEFT JOIN products p ON p.id=m.product_id LEFT JOIN users f ON f.id=p.farmer_id
                  WHERE m.id IN (SELECT MAX(m.id) FROM messages m LEFT JOIN products p ON p.id=m.product_id
                                 WHERE $where GROUP BY m.customer_id, m.product_id)
                  ORDER BY m.id DESC", $params)->fetchAll();
}

function openConversation(): ?array
{
    global $user, $page, $role;
    $support = $page === 'support';
    if ($role === 'admin' && !$support) {
        return null;
    }
    $productId = $support ? null : (int) get('product');
    $customerId = (int) get('customer', (string) $user['id']);
    if (!$support) {
        return $page === 'messages' ? listingConversation($productId, $customerId) : null;
    }
    $customer = row("SELECT id, name, active, role FROM users WHERE id=? AND role<>'admin'", [$customerId]);
    if (!$customer) {
        return null;
    }
    $previous = row('SELECT id FROM messages WHERE customer_id=? AND product_id <=> ? LIMIT 1', [$customerId, $productId]);
    if ($role === 'admin' ? (!$previous || $customerId === $user['id']) : $customerId !== $user['id']) {
        return null;
    }
    return ['customer'=>$customerId, 'product'=>null, 'title'=>$role === 'admin' ? $customer['name'] : 'Customer support',
            'subtitle'=>$role === 'admin' ? ucfirst($customer['role']) . ' · Account #' . $customerId : 'FarmConnect administrator',
            'writable'=>$customer['active']];
}

function listingConversation(int $productId, int $customerId): ?array
{
    global $user;
    $customer = row("SELECT id, name, active FROM users WHERE id=? AND role<>'admin'", [$customerId]);
    if (!$customer) {
        return null;
    }
    $previous = row('SELECT id FROM messages WHERE customer_id=? AND product_id=? LIMIT 1', [$customerId, $productId]);
    $item = row('SELECT p.*, f.name AS farmer, f.active AS farmer_active, f.verified, (' . AVAILABLE . ') AS available'
                . CATALOG . 'WHERE p.id=?', [$productId]);
    if (!$item || $customerId === $item['farmer_id'] || !in_array($user['id'], [$customerId, $item['farmer_id']], true)) {
        return null;
    }
    $asBuyer = $user['id'] === $customerId;
    $request = row('SELECT id FROM purchase_requests WHERE product_id=? AND buyer_id=? LIMIT 1', [$productId, $customerId]);
    if (!$previous && !$request && (!$item['available'] || !$asBuyer)) {
        return null;
    }
    return ['customer'=>$customerId, 'product'=>$productId, 'title'=>$item['name'], 'photo'=>$item['photo'],
            'asBuyer'=>$asBuyer, 'other'=>$asBuyer ? $item['farmer_id'] : $customerId, 'subtitle'=>$asBuyer ? $item['farmer'] : $customer['name'],
            'available'=>$item['available'], 'request'=>$request, 'has_history'=>(bool) ($previous || $request),
            'writable'=>$customer['active'] && $item['farmer_active'] && $item['verified'] && !$item['hidden']];
}

function conversationUrl(?int $product, int $customer): string
{
    return ($product ? '?page=messages&product=' . $product : '?page=support') . '&customer=' . $customer;
}

function sendMessage(): never
{
    global $user;
    requireRole('buyer', 'farmer', 'admin');
    $thread = openConversation();
    if (!$thread || !$thread['writable']) {
        throw new DomainException('This conversation is unavailable.');
    }
    $body = requireText('body', 'a message', 1500);
    query('INSERT INTO messages (customer_id, product_id, sender_id, body) VALUES (?,?,?,?)',
          [$thread['customer'], $thread['product'], $user['id'], $body]);
    redirect(conversationUrl($thread['product'], $thread['customer']));
}

function readMessages(array $thread): array
{
    global $user, $role;
    $params = [$thread['customer'], $thread['product']];
    $messages = query('SELECT m.*, u.name FROM messages m JOIN users u ON u.id=m.sender_id
                       WHERE m.customer_id=? AND m.product_id <=> ? ORDER BY m.id', $params)->fetchAll();
    if ($messages) {
        $params[] = end($messages)['id'];
        $incoming = $role === 'admin' ? 'sender_id=customer_id' : 'sender_id<>?';
        if ($role !== 'admin') {
            $params[] = $user['id'];
        }
        query("UPDATE messages SET seen=1 WHERE customer_id=? AND product_id <=> ? AND id<=? AND seen=0 AND $incoming", $params);
    }
    return $messages;
}

function messageTime(string $utc): string
{
    return date('j M, g:i a', strtotime($utc . ' UTC'));
}
