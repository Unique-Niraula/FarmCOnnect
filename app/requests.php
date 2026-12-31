<?php
declare(strict_types=1);

function submitRequest(): never
{
    global $user;
    requireRole('buyer');
    $id = (int) post('id');
    $note = requireText('note', 'the note', 500, true);
    transaction(function () use ($user, $id, $note) {
        $product = row('SELECT p.*' . CATALOG . 'WHERE p.id = ? AND ' . AVAILABLE . ' FOR UPDATE', [$id]);
        if (!$product || $product['revision'] !== (int) post('revision')) {
            throw new DomainException('This listing has changed. Check its current price and stock before requesting.');
        }
        if ($product['farmer_id'] === $user['id']) {
            throw new DomainException('You cannot request your own listing.');
        }
        $quantity = validateAmount(post('quantity'), $product['unit']);
        if ((float) $quantity > (float) $product['quantity']) {
            throw new DomainException('The quantity exceeds the available stock.');
        }
        if (row("SELECT id FROM purchase_requests WHERE buyer_id=? AND product_id=? AND status IN ('pending','countered') FOR UPDATE", [$user['id'], $id])) {
            throw new DomainException('You already have a pending request for this listing. Check My requests.');
        }
        $offer = post('offer') === '' ? $product['price'] : validateAmount(post('offer'));
        query('INSERT INTO purchase_requests (buyer_id,product_id,product_name,district,pickup_area,quantity,listed_price,unit_price,unit,note)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
              [$user['id'], $id, $product['name'], $product['district'], $product['pickup_area'], $quantity,
               $product['price'], $offer, $product['unit'], $note]);
    });
    redirect('?page=requests', 'Request sent. The farmer can now review it.');
}

function changeRequest(): never
{
    global $user, $role;
    requireRole('buyer', 'farmer');
    $next = post('status');
    $id = (int) post('id');
    transaction(function () use ($id, $next, $user, $role) {
        $request = row('SELECT r.*, p.farmer_id FROM purchase_requests r
                        JOIN products p ON p.id = r.product_id WHERE r.id = ? FOR UPDATE', [$id]);
        $owner = $role === 'buyer' ? 'buyer_id' : 'farmer_id';
        if (!$request || $request[$owner] !== $user['id']) {
            throw new DomainException('Request unavailable.');
        }
        // Only the other party can accept the proposal currently on the table.
        $allowed = match ($request['status']) {
            'pending' => $owner === 'buyer_id' ? ['cancelled'] : ['accepted', 'declined', 'countered'],
            'countered' => $owner === 'buyer_id' ? ['accepted', 'cancelled'] : ['declined'],
            'accepted' => $owner === 'farmer_id' ? ['completed'] : [],
            default => [],
        };
        if (!in_array($next, $allowed, true)) {
            throw new DomainException('This decision is unavailable. Review the latest request.');
        }
        if ($next === 'countered') {
            $price = validateAmount(post('counter_price'));
            if ((float) $price === (float) $request['unit_price']) {
                throw new DomainException('Enter a different price or accept the offer.');
            }
            query("UPDATE purchase_requests SET counter_price=?, status='countered' WHERE id=?", [$price, $id]);
            return;
        }
        if ($next === 'accepted') {
            $product = row('SELECT p.id' . CATALOG . 'JOIN users b ON b.id = ?
                        WHERE p.id = ? AND b.active = 1 AND ' . AVAILABLE . ' FOR UPDATE',
                        [$request['buyer_id'], $request['product_id']]);
            if (!$product) {
                throw new DomainException('The listing or buyer is unavailable. Check visibility and stock.');
            }
            // Recheck stock at the moment of deduction. Another request may have been accepted first.
            $result = query('UPDATE products SET quantity = quantity - ?, revision = revision + 1
                             WHERE id = ? AND quantity >= ?',
                             [$request['quantity'], $request['product_id'], $request['quantity']]);
            if (!$result->rowCount()) {
                throw new DomainException('There is too little stock to accept this request. Restock or decline it.');
            }
        }
        if ($next === 'accepted' && $request['counter_price'] !== null) {
            query("UPDATE purchase_requests SET status='accepted', unit_price=counter_price WHERE id=?", [$id]);
        } else {
            query('UPDATE purchase_requests SET status = ? WHERE id = ?', [$next, $id]);
        }
    });
    redirect('?page=requests', 'Request ' . $next . '.');
}
