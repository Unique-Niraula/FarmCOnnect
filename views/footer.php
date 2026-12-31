</main>
<footer>
    <div class="wrap footer-inner">
        <a class="brand" href="./"><img src="assets/mark.svg" width="29" height="29" alt="">FarmConnect</a>
        <?php if (!getenv('FARM_DSN')): ?><small>College demo · Sample farm listings</small><?php endif ?>
        <div class="actions">
            <a href="?page=guide">How it works</a>
            <a href="<?= $user ? '?page=support' : '?page=guide#support' ?>">Customer support</a>
        </div>
    </div>
</footer>
<div id="toast" role="status" aria-live="polite"></div>
</body>
</html>
