<?php
declare(strict_types=1);

function profileFields(): array
{
    $name = requireText('name', 'your full name', 80);
    $phone = preg_replace('/[ -]/', '', post('phone'));
    if (!preg_match('/^(?:\+977)?9[678]\d{8}$/D', $phone)) {
        throw new DomainException('Enter a Nepali mobile number, for example 9800000000.');
    }
    return [$name, $phone, validateDistrict()];
}

function authenticate(int $id, string $mode): void
{
    $anonymousSaved = $_SESSION['saved'] ?? [];
    if ($anonymousSaved) {
        transaction(function () use ($id, $anonymousSaved) {
            foreach (array_keys($anonymousSaved) as $productId) {
                query('INSERT INTO saved_listings (user_id, product_id)
                       SELECT ?, id FROM products WHERE id=?
                       ON DUPLICATE KEY UPDATE removed_at=NULL', [$id, $productId]);
            }
        });
    }
    session_regenerate_id(true);
    unset($_SESSION['grant_id'], $_SESSION['moderation_uid'], $_SESSION['saved']);
    $_SESSION['uid'] = $id;
    $_SESSION['mode'] = $mode;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function register(): never
{
    global $db;
    $role = post('role');
    if (!in_array($role, ['buyer', 'farmer'], true)) {
        throw new DomainException('Choose a buyer or farmer account.');
    }
    [$name, $phone, $district] = profileFields();
    $email = strtolower(post('email'));
    if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Enter a valid email address.');
    }
    $password = $_POST['password'] ?? null;
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new DomainException('Use a password between 8 and 72 bytes long.');
    }
    try {
        query('INSERT INTO users (role, name, email, password_hash, phone, district) VALUES (?, ?, ?, ?, ?, ?)',
            [$role, $name, $email, password_hash($password, PASSWORD_DEFAULT), $phone, $district]);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('An account already uses this email. Try signing in.');
        }
        throw $e;
    }
    authenticate((int) $db->lastInsertId(), $role);
    if (get('next') === 'support') {
        redirect('?page=support', 'Your account is ready.');
    }
    redirect($role === 'farmer' ? '?page=sell' : buyerDestination(), 'Your account is ready.');
}

function buyerDestination(): string
{
    $itemId = (int) get('product');
    return $itemId > 0 ? '?page=product&id=' . $itemId : '?page=market';
}

function login(): never
{
    $account = row('SELECT u.*, aa.id AS grant_id, aa.granted FROM users u' . ADMIN_ACCESS_JOIN .
                   'WHERE u.email=?', [post('email')]);
    $password = $_POST['password'] ?? null;
    if (!$account || !is_string($password) || !password_verify($password, $account['password_hash'])) {
        throw new DomainException('Check your email and password.');
    }
    if (!$account['active']) {
        session_regenerate_id(true);
        $_SESSION = ['moderation_uid'=>$account['id'], 'csrf'=>bin2hex(random_bytes(32))];
        redirect('?page=moderation-inbox');
    }
    $mode = $account['granted'] ? 'admin' : $account['role'];
    if ($account['role'] !== 'admin') {
        if ((int) get('product') > 0) {
            $mode = 'buyer';
        } elseif (in_array(get('next'), ['sell', 'support'], true)) {
            $mode = $account['role'];
        }
    }
    authenticate($account['id'], $mode);
    if ($account['granted']) {
        $_SESSION['grant_id'] = $account['grant_id'];
    }
    if (get('next') === 'support') {
        redirect('?page=support');
    }
    if (get('next') === 'sell' && $mode !== 'admin') {
        redirect('?page=sell');
    }
    redirect(match ($mode) {
        'admin' => '?page=admin',
        'farmer' => '?page=listings',
        default => buyerDestination(),
    });
}

function switchMode(): never
{
    global $user, $role;
    requireRole('buyer', 'farmer', 'admin');
    $mode = post('mode');
    if ($mode === 'admin' && $user['can_admin']) {
        $_SESSION['mode'] = 'admin';
        redirect('?page=admin');
    }
    $allowed = $user['role'] === 'farmer' ? ['buyer','farmer'] : ['buyer'];
    if ($user['role'] === 'admin' || !in_array($mode, $allowed, true)) {
        throw new DomainException('That mode is unavailable for your account.');
    }
    $_SESSION['mode'] = $mode;
    if ($role === 'admin') {
        redirect($mode === 'farmer' ? '?page=listings' : '?page=market');
    }
    if (get('page') === 'product' && (int) get('id') > 0) {
        redirect('?page=product&id=' . (int) get('id'));
    }
    if (get('page') === 'messages' && (int) get('product') > 0) {
        redirect(conversationUrl((int) get('product'), (int) get('customer', (string) $user['id'])));
    }
    redirect($mode === 'farmer' ? '?page=listings' : '?page=market');
}

function updateProfile(): never
{
    global $user;
    requireRole('buyer', 'farmer', 'admin');
    [$name, $phone, $district] = profileFields();
    query('UPDATE users SET name = ?, phone = ?, district = ? WHERE id = ?', [$name, $phone, $district, $user['id']]);
    redirect('?page=profile', 'Profile saved.');
}
