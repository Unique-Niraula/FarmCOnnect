<?php
declare(strict_types=1);

require __DIR__ . '/../app/database.php';
require ROOT . '/app/common.php';
require ROOT . '/app/accounts.php';
require ROOT . '/app/verification.php';
require ROOT . '/app/catalog.php';
require ROOT . '/app/requests.php';
require ROOT . '/app/reviews.php';
require ROOT . '/app/admin.php';
require ROOT . '/app/moderation.php';
require ROOT . '/app/messages.php';
require ROOT . '/app/prices.php';

date_default_timezone_set('Asia/Kathmandu');
header("Content-Security-Policy: default-src 'self'; img-src 'self' blob:; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
session_name('farmconnect');
session_start(['cookie_httponly'=>true, 'cookie_samesite'=>'Lax', 'cookie_secure'=>!empty($_SERVER['HTTPS']), 'use_strict_mode'=>true]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);
$error = '';
$page = get('page', 'market');
$titles = [
    'market'=>'Marketplace', 'product'=>'Listing details', 'saved'=>'Saved listings', 'guide'=>'How it works',
    'login'=>'Log in', 'register'=>'Create account', 'profile'=>'My profile', 'listings'=>'My listings',
    'sell'=>'Become a farmer', 'review'=>'Review farmer application',
    'admin-access'=>'Admin access', 'admin-case'=>'Review case',
    'admin-account'=>'Manage account', 'admin-listing'=>'Moderate listing', 'report'=>'Submit a report',
    'moderation-inbox'=>'Moderation inbox', 'farm'=>'Farm profile', 'leave-review'=>'Review purchase',
    'admin-review'=>'Moderate review',
    'edit'=>get('id') ? 'Edit listing' : 'Add listing', 'requests'=>'Requests', 'admin'=>'Administration',
    'missing'=>'Page unavailable', 'messages'=>'Messages', 'support'=>'Customer support', 'prices'=>'Wholesale prices',
];
$permissions = ['profile'=>['admin','farmer','buyer'], 'listings'=>['farmer'], 'edit'=>['farmer'],
                'sell'=>['buyer','farmer'], 'review'=>['admin'], 'admin-access'=>['admin'], 'admin-case'=>['admin'],
                'admin-account'=>['admin'], 'admin-listing'=>['admin'], 'admin-review'=>['admin'], 'report'=>['buyer','farmer'],
                'leave-review'=>['buyer'],
                'messages'=>['buyer','farmer','admin'], 'support'=>['buyer','farmer','admin'],
                'requests'=>['buyer','farmer','admin'], 'admin'=>['admin']];
if (!isset($titles[$page])) {
    $page = 'missing';
}
try {
    $db = connectDatabase();
    $user = isset($_SESSION['uid']) ? row('SELECT u.id, u.role, u.name, u.email, u.phone, u.district, u.verified,
                   aa.id AS grant_id, aa.granted FROM users u' . ADMIN_ACCESS_JOIN .
                   'WHERE u.id=? AND u.active=1', [$_SESSION['uid']]) : null;
    if (!$user) {
        if (isset($_SESSION['uid'])) {
            $_SESSION['moderation_uid'] = $_SESSION['uid'];
        }
        unset($_SESSION['uid'], $_SESSION['mode'], $_SESSION['grant_id']);
    } else {
        // Only a fresh login can activate a grant. A revoked session cannot reuse it.
        $user['can_admin'] = $user['granted'] && $user['grant_id'] === ($_SESSION['grant_id'] ?? null);
    }
    $moderationOnly = isset($_SESSION['moderation_uid'])
        ? row('SELECT id, active FROM users WHERE id=?', [$_SESSION['moderation_uid']]) : null;
    $role = $user['role'] ?? 'visitor';
    if (!empty($user['can_admin']) && ($_SESSION['mode'] ?? '') === 'admin') {
        $role = 'admin';
    } elseif ($role === 'farmer' && ($_SESSION['mode'] ?? '') === 'buyer') {
        $role = 'buyer';
    }
    if (isset($permissions[$page]) && !in_array($role, $permissions[$page], true)) {
        if (!$user) {
            $next = in_array($page, ['support','sell'], true) ? '&next=' . $page : '';
            redirect('?page=login' . $next, 'Please log in to continue.');
        }
        $page = 'missing';
    }
    if ($page === 'moderation-inbox' && !$user && !$moderationOnly) {
        redirect('?page=login', 'Sign in to view your moderation inbox.');
    }
    if ($page === 'admin-access' && $user['role'] !== 'admin') {
        $page = 'missing';
    }
    if ($user && in_array($page, ['login','register'], true)) {
        if ($role !== 'admin' && (get('role') === 'farmer' || get('next') === 'sell')) {
            redirect('?page=sell');
        }
        redirect('?page=market');
    }
    if ($page === 'messages' && get('unread') === '1' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        header('Content-Type: application/json');
        echo json_encode(['count'=>unreadMessages()]);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $page !== 'missing') {
        try {
            if (!hash_equals($_SESSION['csrf'], post('csrf'))) {
                throw new DomainException('This form has expired or the upload is too large. Refresh and try again.');
            }
            switch (post('action')) {
                case 'login':
                case 'register':
                    if ($user) {
                        throw new DomainException('Sign out before changing accounts.');
                    }
                    post('action') === 'login' ? login() : register();
                case 'logout':
                    $_SESSION = [];
                    session_destroy();
                    redirect('?page=market');
                case 'profile': updateProfile();
                case 'switch-mode': switchMode();
                case 'apply-farmer': applyAsFarmer();
                case 'review-farmer': reviewApplication();
                case 'listing': saveListing();
                case 'publish': toggleListing();
                case 'favorite': saveFavorite();
                case 'request': submitRequest();
                case 'decision': changeRequest();
                case 'moderate':
                    if (!in_array($page, ['admin','admin-account','admin-listing','admin-review'], true)) {
                        throw new DomainException('Open the moderation controls in Administration.');
                    }
                    moderate();
                case 'report':
                    if ($page === 'report') {
                        submitModerationReport();
                    }
                    throw new DomainException('Open the report form first.');
                case 'appeal':
                    if ($page === 'moderation-inbox') {
                        submitModerationAppeal();
                    }
                    throw new DomainException('Open your moderation inbox first.');
                case 'listing-review':
                    if ($page === 'leave-review') {
                        submitListingReview((int) get('id'));
                    }
                    throw new DomainException('Open the review form from your purchase history.');
                case 'review-case':
                    if ($page === 'admin-case') {
                        decideModerationCase((int) get('id'));
                    }
                    throw new DomainException('Open the case in Administration.');
                case 'admin-access':
                    if ($page !== 'admin-access') {
                        throw new DomainException('Open Admin access from the Accounts dashboard.');
                    }
                    changeAdminAccess();
                case 'message': sendMessage();
                default: throw new DomainException('The form could not be processed.');
            }
        } catch (DomainException $e) {
            $error = $e->getMessage();
            http_response_code(422);
        }
    }
    $categories = query('SELECT * FROM categories WHERE active=1 ORDER BY id')->fetchAll();
    $id = (int) get('id');
    $savedIds = in_array($page, ['farm','market','saved','product'], true) ? savedListingIds() : [];
    if ($page === 'farm') {
        $farm = publicFarm($id);
        if (!$farm) {
            $page = 'missing';
        } else {
            $titles['farm'] = $farm['name'];
        }
    }
    if ($page === 'leave-review') {
        $purchase = reviewPurchase($id);
        $existingReview = $purchase ? row('SELECT id FROM listing_reviews WHERE request_id=?', [$id]) : null;
        if (!$purchase) {
            $page = 'missing';
        }
    }
    if ($page === 'admin-review') {
        $listingReview = listingReview($id);
        if (!$listingReview) {
            $page = 'missing';
        }
    }
    if ($page === 'report') {
        $target = reportTarget();
        if (!$target) {
            $page = 'missing';
        }
    }
    if ($page === 'admin-case') {
        $case = loadModerationCase($id);
        if (!$case) {
            $page = 'missing';
        }
    }
    if ($page === 'admin-account') {
        $targetAccount = adminAccount($id);
        if (!$targetAccount) {
            $page = 'missing';
        }
    }
    if ($page === 'admin-listing') {
        $item = adminListing($id);
        if (!$item) {
            $page = 'missing';
        }
    }
    if ($page === 'admin-access') {
        $targetAccount = accessTarget($id);
        if (!$targetAccount) {
            $page = 'missing';
        }
    }
    if ($page === 'listings' && !$user['verified']) {
        redirect('?page=sell');
    }
    if ($page === 'sell') {
        if ($role === 'farmer' && $user['verified']) {
            redirect('?page=listings');
        }
        $application = latestApplication($user['id']);
        if ($user['role'] === 'farmer') {
            $titles['sell'] = 'Farmer verification';
        }
    }
    if ($page === 'review') {
        $application = row("SELECT a.*, u.name, u.phone, u.email, u.active, reviewer.name AS reviewer
                            FROM farmer_applications a JOIN users u ON u.id=a.user_id
                            LEFT JOIN users reviewer ON reviewer.id=a.reviewed_by WHERE a.id=?", [$id]);
        if (!$application || $application['user_id'] === $user['id']) {
            $page = 'missing';
        }
    }
    if ($page === 'product') {
        $product = row('SELECT p.*, f.name AS farmer, c.name AS category' . CATALOG . 'WHERE p.id=? AND ' . AVAILABLE, [$id]);
        if (!$product) {
            $page = 'missing';
        } else {
            $titles['product'] = $product['name'];
        }
    }
    if ($page === 'edit') {
        $product = $id ? row('SELECT * FROM products WHERE id=? AND farmer_id=?', [$id, $user['id']]) : null;
        if (!$user['verified'] || ($id && !$product)) {
            $page = 'missing';
        }
    }
    $thread = null;
    if ($page === 'support' && $role === 'admin' && get('customer') === '') {
        redirect('?page=messages');
    }
    if ($page === 'support' || ($page === 'messages' && get('product') !== '')) {
        $thread = openConversation();
        if (!$thread) {
            $page = 'missing';
        } else {
            $messages = readMessages($thread);
        }
    }
    if ($page === 'missing') {
        http_response_code(404);
    }
    $view = match ($page) {
        'saved' => 'market',
        'support' => 'messages',
        'login', 'register', 'profile' => 'account',
        default => $page,
    };
    ob_start();
    require ROOT . '/views/header.php';
    require ROOT . '/views/' . $view . '.php';
    require ROOT . '/views/footer.php';
    ob_end_flush();
} catch (Throwable $exception) {
    if (ob_get_level() > 0) {
        ob_clean();
    }
    error_log((string) $exception);
    http_response_code(503);
    echo 'FarmConnect is temporarily unavailable. Please try again in a moment.';
}
