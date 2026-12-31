<?php $unit = $product['unit'] ?? post('unit', 'kg'); ?>
<section class="wrap form-width inner">
    <a class="back" href="?page=listings"><?= icon('arrow-left') ?>My listings</a>
    <div class="paper">
        <h1><?= escape($titles['edit']) ?></h1>
        <form method="post" enctype="multipart/form-data" class="stack">
            <?= csrfField() ?><input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="revision" value="<?= escape(post('revision', (string) ($product['revision'] ?? 0))) ?>">
            <div class="pair">
                <label>Product name<input name="name" required maxlength="90" placeholder="Local tomatoes" value="<?= escape(post('name', $product['name'] ?? '')) ?>"></label>
                <label>Local name (optional)<input name="local_name" maxlength="100" placeholder="Golbheda, गोलभेडा" value="<?= escape(post('local_name', $product['local_name'] ?? '')) ?>"></label>
            </div>
            <div class="pair">
                <label>Category<select name="category" required><option value="">Select category</option><?= options(array_column($categories, 'name', 'id'), post('category', (string) ($product['category_id'] ?? ''))) ?></select></label>
                <label>Pickup district<select name="district" required><?= options(array_combine(DISTRICTS, DISTRICTS), post('district', $product['district'] ?? $user['district'])) ?></select></label>
            </div>
            <label>Pickup area (optional)<input name="pickup_area" maxlength="100" placeholder="Village, ward or nearby market" value="<?= escape(post('pickup_area', $product['pickup_area'] ?? '')) ?>"></label>
            <div class="triple animal-fields">
                <label>Animal type<input name="species" maxlength="50" list="species" placeholder="Goat" value="<?= escape(post('species', $product['species'] ?? '')) ?>"></label>
                <datalist id="species"><?= options(array_combine(['Cattle','Buffalo','Goat','Sheep','Pig','Poultry'], ['Cattle','Buffalo','Goat','Sheep','Pig','Poultry']), '') ?></datalist>
                <label>Breed (optional)<input name="breed" maxlength="80" placeholder="Khari" value="<?= escape(post('breed', $product['breed'] ?? '')) ?>"></label>
                <label>Age (optional)<input name="animal_age" maxlength="40" placeholder="14 months" value="<?= escape(post('animal_age', $product['animal_age'] ?? '')) ?>"></label>
            </div>
            <div class="triple">
                <label>Unit<select name="unit" <?= $product ? 'disabled' : '' ?>><?= options(array_combine(UNITS, UNITS), $unit) ?></select></label>
                <label>Price per unit (Rs.)<input type="number" step=".01" min=".01" max="99999999.99" name="price" required value="<?= escape(post('price', $product['price'] ?? '')) ?>"></label>
                <label>Available quantity<input type="number" name="quantity" min="<?= $product ? '0' : '0.01' ?>" max="99999999.99" step=".01" required value="<?= escape(post('quantity', $product['quantity'] ?? '')) ?>"></label>
            </div>
            <a class="text-link price-link" href="?page=prices" target="_blank" rel="noopener"><?= icon('chart-no-axes-combined') ?> Compare wholesale prices <?= icon('external-link') ?></a>
            <label>Description<textarea name="description" maxlength="1200" required rows="4" placeholder="Describe your listing and when buyers can collect it."><?= escape(post('description', $product['description'] ?? '')) ?></textarea></label>
            <label>Listing photo
                <img id="preview" alt="Selected photo" <?= $product ? 'src="' . escape(photoUrl($product['photo'])) . '"' : 'hidden' ?>>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" <?= $product ? '' : 'required' ?>>
                <small>JPG, PNG or WebP up to 5 MB. <?= $product ? 'Choose a file to replace the current photo.' : '' ?></small>
            </label>
            <div class="row-between">
                <a class="text-link" href="?page=listings">Cancel</a>
                <button class="button" name="action" value="listing"><?= $product ? 'Save changes' : 'Publish listing' ?></button>
            </div>
        </form>
    </div>
</section>
