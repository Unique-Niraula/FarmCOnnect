<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($titles[$page]) ?> · FarmConnect</title>
    <link rel="icon" href="assets/mark.svg">
    <link rel="preload" href="assets/fonts/dm-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="assets/main.css">
    <script defer src="assets/app.js"></script>
</head>
<body>
<a class="skip" href="#content">Skip to content</a>
<header class="site-head">
    <div class="wrap head-inner">
        <a href="./" class="brand"><img src="assets/mark.svg" width="39" height="39" alt="">FarmConnect</a>
        <nav class="primary" id="nav" aria-label="Main">
            <?php
            $links = match ($role) {
                'admin'=>['admin'=>'Administration', 'requests'=>'Requests', 'market'=>'Marketplace'],
                'farmer'=>['market'=>'Marketplace', 'listings'=>'My listings', 'requests'=>'Requests'],
                'buyer'=>['market'=>'Marketplace', 'requests'=>'My requests'],
                default=>['market'=>'Marketplace', 'guide'=>'How it works', 'register&role=farmer'=>'For farmers'],
            };
            $links['prices'] = 'Market prices';
            $unread = $user ? unreadMessages() : 0;
            if ($user) {
                $links['messages'] = $role === 'admin' ? 'Support' : 'Messages';
            }
            if ($role === 'buyer') {
                $links['sell'] = $user['role'] === 'buyer' ? 'Become a farmer' : 'My farm';
            } elseif ($role === 'farmer' && !$user['verified']) {
                $links['sell'] = 'Farmer verification';
                unset($links['listings']);
            }
            foreach ($links as $navPage => $label): ?>
                <a href="?page=<?= escape($navPage) ?>" <?= ($page === $navPage || ($page === 'support' && $navPage === 'messages') || (in_array($page, ['admin-access','review','admin-account','admin-listing','admin-case','admin-review'], true) && $navPage === 'admin') || (in_array($page, ['product','farm'], true) && $navPage === 'market')) ? 'aria-current="page"' : '' ?>>
                    <?= $label ?>
                    <?php if ($navPage === 'messages'): ?><span id="unread" aria-live="polite" <?= $unread ? '' : 'hidden' ?>><?= $unread ?></span><?php endif ?>
                </a>
            <?php endforeach ?>
            <?php if (!$user): ?><a class="mobile-join" href="?page=register">Sign up</a><?php endif ?>
        </nav>
        <div class="account-links">
            <?php if (in_array($role, ['visitor','buyer'], true)): ?>
                <a class="saved-link <?= $page === 'saved' ? 'active' : '' ?>" href="?page=saved" aria-label="Saved listings"><?= icon('heart') ?><span>Saved</span></a>
                <span class="divider"></span>
            <?php endif ?>
            <?php if ($moderationOnly): ?>
                <a class="text-link" href="?page=moderation-inbox">Moderation inbox</a>
            <?php elseif (!$user): ?>
                <a class="login-link" href="?page=login">Log in</a>
                <a class="button signup" href="?page=register">Sign up <?= icon('arrow-up-right') ?></a>
            <?php else: ?>
                <details class="account-menu">
                    <summary aria-label="Account menu for <?= escape($user['name']) ?>"><span class="avatar"><?= escape(preg_match('/^./u', $user['name'], $letter) ? strtoupper($letter[0]) : 'U') ?></span><span><?= escape(explode(' ', $user['name'])[0]) ?></span><?= icon('chevron-down') ?></summary>
                    <div class="menu-sheet">
                        <p><?= escape($user['name']) ?><small><?= ucfirst($role) ?></small></p>
                        <?php require ROOT . '/views/switch.php' ?>
                        <?php if ($user['can_admin'] && $role !== 'admin'): ?>
                            <form method="post" action="?page=profile">
                                <?= csrfField() ?><input type="hidden" name="action" value="switch-mode">
                                <button name="mode" value="admin"><?= icon('user') ?>Switch to admin</button>
                            </form>
                        <?php endif ?>
                        <a href="?page=profile"><?= icon('user') ?>My profile</a>
                        <a href="?page=moderation-inbox"><?= icon('inbox') ?>Moderation inbox</a>
                        <a href="?page=support"><?= icon('life-buoy') ?><?= $role === 'admin' ? 'Support inbox' : 'Customer support' ?></a>
                        <form method="post" action="?page=profile"><?= csrfField() ?><button name="action" value="logout"><?= icon('log-out') ?>Log out</button></form>
                    </div>
                </details>
            <?php endif ?>
            <button type="button" class="nav-trigger icon-button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="nav"><?= icon('menu') ?><?php if ($user): ?><span id="mobile-unread" <?= $unread ? '' : 'hidden' ?>><?= $unread ?></span><?php endif ?></button>
        </div>
    </div>
</header>
<main id="content">
<?php if ($notice || $error): ?>
    <div class="wrap"><div class="notice <?= $error ? 'error' : '' ?>" role="<?= $error ? 'alert' : 'status' ?>">
        <?= icon($error ? 'triangle-alert' : 'circle-check') ?><?= escape($error ?: $notice) ?>
    </div></div>
<?php endif ?>
