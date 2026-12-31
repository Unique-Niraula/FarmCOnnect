<section class="wrap inner conversations">
    <?php if (!$thread): ?>
        <div class="row-between page-title">
            <h1><?= $role === 'admin' ? 'Support inbox' : 'Messages' ?></h1>
            <?php if ($role !== 'admin'): ?><a class="text-link" href="?page=support"><?= icon('life-buoy') ?> Customer support</a><?php endif ?>
        </div>
        <div id="inbox">
            <?php $chats = conversations(); ?>
            <?php if (!$chats): ?>
                <div class="empty">
                    <?= icon('messages-square') ?><h2>No messages yet</h2>
                    <?php if ($role === 'buyer'): ?><p>Choose a listing to ask the farmer a question or discuss a price.</p><a class="button" href="./">Browse listings</a>
                    <?php elseif ($role === 'farmer'): ?><p>Questions from buyers will appear here.</p>
                    <?php else: ?><p>Questions from buyers and farmers will appear here.</p><?php endif ?>
                </div>
            <?php endif ?>
            <div class="list">
                <?php foreach ($chats as $chat):
                    $mine = $role === 'admin' ? $chat['sender_id'] !== $chat['customer_id'] : $chat['sender_id'] === $user['id'];
                    $name = $chat['product'] ?? ($role === 'admin' ? $chat['customer'] : 'Customer support');
                    $other = $chat['product'] ? ($user['id'] === $chat['customer_id'] ? $chat['farmer'] : $chat['customer']) : 'Support'; ?>
                    <a class="chat-row" href="<?= escape(conversationUrl($chat['product_id'], $chat['customer_id'])) ?>">
                        <?php if ($chat['photo']): ?><img alt="" src="<?= escape(photoUrl($chat['photo'])) ?>">
                        <?php else: ?><span class="support-icon"><?= icon('life-buoy') ?></span><?php endif ?>
                        <div><h3><?= escape($name) ?></h3>
                            <p><?= $mine ? 'You' : escape($role === 'admin' ? $chat['customer'] : $other) ?> · <?= escape($chat['body']) ?></p>
                        </div>
                        <small><?= messageTime($chat['created_at']) ?>
                            <?php if (!$mine && !$chat['seen']): ?><strong>New</strong><?php endif ?>
                        </small>
                    </a>
                <?php endforeach ?>
            </div>
        </div>
    <?php else: ?>
        <a class="back" href="?page=messages"><?= icon('arrow-left') ?><?= $role === 'admin' ? 'Support inbox' : 'Messages' ?></a>
        <div class="paper conversation">
            <div class="chat-head">
                <?php if ($thread['product']): ?><img src="<?= escape(photoUrl($thread['photo'])) ?>" alt="">
                <?php else: ?><span class="support-icon"><?= icon('life-buoy') ?></span><?php endif ?>
                <div><h1><?= escape($thread['title']) ?></h1><p><?= escape($thread['subtitle']) ?></p></div>
                <div class="actions">
                    <?php if ($thread['product'] && $thread['asBuyer'] !== ($role === 'buyer')): ?>
                        <?php require ROOT . '/views/switch.php' ?>
                    <?php else: ?>
                        <?php if (!empty($thread['available'])): ?><a class="text-link" href="?page=product&amp;id=<?= $thread['product'] ?>"><?= $role === 'buyer' ? 'View listing & make offer' : 'View listing' ?> <?= icon('arrow-up-right') ?></a><?php endif ?>
                        <?php if (!empty($thread['request'])): ?><a class="text-link" href="?page=requests">Requests <?= icon('arrow-right') ?></a><?php endif ?>
                    <?php endif ?>
                </div>
            </div>
            <div id="history" role="log" aria-label="Conversation" tabindex="0" data-last="<?= $messages ? end($messages)['id'] : 0 ?>">
                <?php if (!$messages): ?>
                    <div class="chat-intro">
                        <?php if ($thread['product']): ?>
                            <p>Ask about availability, price or pickup.</p>
                            <small>Send offers through the listing so both sides can confirm the price.</small>
                        <?php else: ?>
                            <p>How can we help?</p>
                            <small>Include your listing name or request number. An administrator can reply here.</small>
                        <?php endif ?>
                    </div>
                <?php endif ?>
                <?php foreach ($messages as $message):
                    $mine = $message['sender_id'] === $user['id']; ?>
                    <div class="bubble <?= $mine ? 'mine' : '' ?>">
                        <p><?= escape($message['body']) ?></p>
                        <small><?= $mine ? 'You' : ((!$thread['product'] && $message['sender_id'] !== $thread['customer']) ? 'Support' : escape($message['name'])) ?> · <?= messageTime($message['created_at']) ?></small>
                    </div>
                <?php endforeach ?>
            </div>
            <?php if ($thread['product'] && $thread['has_history']): ?>
                <p class="moderation-block"><a class="text-link" href="?page=report&amp;source=conversation&amp;id=<?= $thread['product'] ?>&amp;customer=<?= $thread['customer'] ?>">Report this account</a></p>
            <?php endif ?>
            <?php if ($thread['writable']): ?>
                <form method="post" class="stack composer">
                    <?= csrfField() ?>
                    <textarea name="body" rows="2" required aria-label="Message" maxlength="1500" placeholder="Write a message…"><?= escape(post('body')) ?></textarea>
                    <button class="button" name="action" value="message"><?= icon('send') ?>Send</button>
                </form>
            <?php else: ?><p class="chat-intro">This conversation is read-only.</p><?php endif ?>
        </div>
    <?php endif ?>
</section>
