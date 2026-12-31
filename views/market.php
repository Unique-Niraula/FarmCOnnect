<?php
$saved = $page === 'saved';
$items = browse($saved);
$marketCopy = $saved ? null : marketplaceSettings();
$districts = DISTRICTS;
$filters = array_filter(['q'=>get('q'), 'district'=>get('district'), 'category'=>get('category'),
    'min'=>get('min'), 'max'=>get('max'), 'unit'=>get('unit'), 'sort'=>get('sort')], fn($v) => $v !== '');
$categoryLink = function ($value) use ($filters, $page) {
    return '?' . escape(http_build_query(['page'=>$page, 'category'=>$value] + $filters)) . '#produce';
};
$extra = count(array_intersect_key($filters, array_flip(['min','max','unit'])));
?>
<form id="search" action="#produce" method="get" class="<?= $saved ? 'saved-header wrap' : 'hero' ?>">
    <input type="hidden" name="page" value="<?= $page ?>">
    <div class="<?= $saved ? '' : 'wrap hero-inner' ?>">
        <?php if ($saved): ?>
            <h1>Saved listings</h1>
            <p><?= $role === 'buyer' ? 'Your picks are saved to your account.' : 'Your picks for this browser session. Log in to keep them in your account.' ?></p>
        <?php else: ?>
            <h1>Fresh from <em>Nepal’s farms.</em></h1>
            <p><?= escape($marketCopy['description']) ?></p>
        <?php endif ?>
        <div class="search-box">
            <label class="search-text">
                <?= icon('search') ?>
                <input type="search" name="q" value="<?= escape(get('q')) ?>" maxlength="100" aria-label="Search products, farms or places" placeholder="Search products, farms or places">
            </label>
            <label class="search-location">
                <?= icon('map-pin') ?>
                <select name="district" aria-label="District">
                    <option value="">All districts</option>
                    <?= options(array_combine($districts, $districts), get('district')) ?>
                </select>
                <?= icon('chevron-down') ?>
            </label>
            <button class="button" type="submit">Search</button>
        </div>
    </div>
    <?php foreach (['category','unit','min','max','sort'] as $key): if (get($key) !== ''): ?>
        <input type="hidden" name="<?= $key ?>" value="<?= escape(get($key)) ?>">
    <?php endif; endforeach ?>
</form>
<?php if (!empty($marketCopy['announcement'])): ?>
    <aside class="wrap moderation-block" aria-label="Marketplace announcement">
        <p class="paper"><?= nl2br(escape($marketCopy['announcement'])) ?></p>
    </aside>
<?php endif ?>
<section class="wrap catalog" id="produce">
    <div class="tools">
        <div class="category-strip" aria-label="Categories">
            <a class="chip <?= get('category') === '' ? 'selected' : '' ?>" href="<?= $categoryLink(null) ?>"><?= icon('layout-grid') ?>All listings</a>
            <?php foreach ($categories as $cat): ?>
                <a class="chip <?= (int) get('category') === $cat['id'] ? 'selected' : '' ?>" href="<?= $categoryLink($cat['id']) ?>"><?= icon($cat['icon']) ?><?= $cat['name'] === 'Other farm products' ? 'Other' : escape($cat['name']) ?></a>
            <?php endforeach ?>
        </div>
        <button type="button" class="chip filter-button" data-dialog="filters"><?= icon('sliders-horizontal') ?>Filters<?= $extra ? ' (' . $extra . ')' : '' ?></button>
    </div>
    <dialog id="filters" aria-labelledby="filter-title">
        <div class="row-between">
            <h2 id="filter-title">Filter listings</h2>
            <button type="button" class="icon-button" aria-label="Close" data-close><?= icon('x') ?></button>
        </div>
        <form method="get" action="#produce" class="stack">
            <input type="hidden" name="page" value="<?= $page ?>">
            <?php foreach (['q','sort'] as $key): ?>
                <input type="hidden" name="<?= $key ?>" value="<?= escape(get($key)) ?>">
            <?php endforeach ?>
            <label>Category<select name="category"><option value="">All categories</option><?= options(array_column($categories, 'name', 'id'), get('category')) ?></select></label>
            <label>District<select name="district"><option value="">All districts</option><?= options(array_combine($districts, $districts), get('district')) ?></select></label>
            <label>Unit<select name="unit"><option value="">Any unit</option><?= options(array_combine(UNITS, UNITS), get('unit')) ?></select></label>
            <div class="pair">
                <label>Min price (Rs.)<input type="number" min="0" step=".01" name="min" value="<?= escape(get('min')) ?>" placeholder="0"></label>
                <label>Max price (Rs.)<input type="number" min="0" step=".01" name="max" value="<?= escape(get('max')) ?>" placeholder="Any"></label>
            </div>
            <div class="row-between"><a class="text-link" href="?page=<?= $page ?>#produce">Clear all</a><button class="button">Apply filters</button></div>
        </form>
    </dialog>
    <div class="row-between results-head">
        <h2><?= $saved ? 'Your picks' : (get('q') !== '' ? 'Search results' : 'Farm listings') ?> <span><?= count($items) ?></span></h2>
        <form class="sort" action="#produce" method="get">
            <input type="hidden" name="page" value="<?= $page ?>">
            <?php foreach ($filters as $key=>$value): if ($key !== 'sort'): ?>
                <input type="hidden" name="<?= $key ?>" value="<?= escape($value) ?>">
            <?php endif; endforeach ?>
            <label><span>Sort by</span><select aria-label="Sort by" name="sort" data-submit><?= options(SORTS, get('sort', 'newest')) ?></select><?= icon('chevron-down') ?></label>
            <noscript><button>Sort</button></noscript>
        </form>
    </div>
    <?php if ($extra || get('q') !== '' || get('district') !== ''): ?>
        <div class="applied">
            <?php foreach (['q'=>'', 'district'=>'', 'unit'=>'Per ', 'min'=>'From Rs. ', 'max'=>'To Rs. '] as $key=>$label):
                if (isset($filters[$key])): ?>
                <a href="?<?= escape(http_build_query(['page'=>$page, $key=>null] + $filters)) ?>#produce" aria-label="Remove filter <?= escape($label . $filters[$key]) ?>"><?= escape($label . $filters[$key]) ?> <?= icon('x') ?></a>
            <?php endif; endforeach ?>
            <a class="text-link" href="?page=<?= $page ?>#produce">Clear all</a>
        </div>
    <?php endif ?>
    <div class="product-grid">
        <?php foreach ($items as $index=>$product): ?>
            <?php require ROOT . '/views/product-card.php' ?>
        <?php endforeach ?>
    </div>
    <?php if (!$items): ?>
        <div class="empty">
            <?php if ($saved && !$savedIds): ?>
                <?= icon('heart') ?><h2>No saved listings yet</h2><p>Tap the heart on a listing to keep it here.</p><a class="button" href="./">Browse listings</a>
            <?php else: ?>
                <?= icon('search') ?><h2>No listings found</h2><p>Try another name or broaden your filters.</p><a class="button" href="?page=<?= $page ?>#produce">Reset search</a>
            <?php endif ?>
        </div>
    <?php endif ?>
</section>
