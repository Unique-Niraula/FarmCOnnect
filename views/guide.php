<section class="wrap inner guide">
    <h1>How FarmConnect works</h1>
    <p>Farmers list what they have available. Buyers request a quantity and arrange pickup directly with the farmer.</p>
    <div class="guide-columns">
        <div>
            <h2><?= icon('shopping-basket') ?> Buying from a farm</h2>
            <ol>
                <li>Search by product, breed, pickup area or district. Local names work too. Try “golbheda” for tomatoes.</li>
                <li>Sign in as a buyer and open a listing. Chat with the farmer, then send a quantity and an optional price per unit.</li>
                <li>Check <strong>My requests</strong> for the farmer’s reply. Accept a counteroffer or cancel before either party accepts.</li>
                <li>Once accepted, call the farmer to agree on collection and payment. Both of you can now see each other’s number.</li>
            </ol>
            <a class="button" href="./#produce">Browse listings <?= icon('arrow-right') ?></a>
        </div>
        <div>
            <h2><?= icon('sprout') ?> Selling on FarmConnect</h2>
            <ol>
                <li>Choose <strong>Become a farmer</strong> in your account menu, or select <strong>Sell products</strong> at signup. You can buy and sell with one login.</li>
                <li>Enter your farm location and products. Give a cooperative or farm registration reference, or arrange a farm visit. An administrator checks your details before you can publish.</li>
                <li>Open <strong>My listings</strong> to add a photo, custom name, price, quantity and pickup location. Select Livestock for animals or Other farm products for a specialty item.</li>
                <li>Accept, decline or suggest a different price. Stock falls when you accept a request or a buyer accepts your counteroffer.</li>
                <li>Confirm the handover by choosing <strong>Mark collected</strong>. Update your available quantity after each harvest.</li>
            </ol>
            <?php if (!$user): ?><a class="button secondary" href="?page=register&amp;role=farmer">Register as a farmer</a>
            <?php elseif ($role === 'farmer'): ?><a class="button secondary" href="?page=listings"><?= $user['verified'] ? 'My listings' : 'Farmer verification' ?></a>
            <?php elseif ($role === 'buyer'): require ROOT . '/views/switch.php'; endif ?>
        </div>
    </div>
    <div class="help" id="marketplace-rules">
        <h2><?= icon('badge-check') ?> Marketplace rules</h2>
        <p>Describe products, pickup details and stock accurately, and use photos you have permission to share. Keep listings limited to lawful farm products. Treat other members respectfully and report suspected fraud, unsafe items or misleading listings from the relevant listing, request or conversation.</p>
        <p>FarmConnect staff can correct or hide listings and warn or suspend accounts. Open your moderation inbox to see decisions, report outcomes and appeal options.</p>
        <a class="button secondary" href="?page=moderation-inbox">Open moderation inbox</a>
    </div>
    <div class="help" id="support">
        <h2><?= icon('life-buoy') ?> Customer support</h2>
        <p>For help with verification, listings or a purchase, send a message to the FarmConnect administrator.</p>
        <a class="button secondary" href="<?= $user ? '?page=support' : '?page=login&amp;next=support' ?>"><?= $user ? 'Open support' : 'Log in for support' ?></a>
    </div>
</section>
