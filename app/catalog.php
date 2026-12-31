<?php
declare(strict_types=1);

const CATALOG = ' FROM products p JOIN users f ON f.id = p.farmer_id JOIN categories c ON c.id = p.category_id ';
const AVAILABLE = "p.published = 1 AND p.hidden = 0 AND p.quantity > 0 AND f.role = 'farmer' AND f.verified = 1 AND f.active = 1 AND c.active = 1";
const SORTS = ['newest'=>'Newest first', 'low'=>'Price: low to high', 'high'=>'Price: high to low', 'stock'=>'Most available'];

function marketplaceSettings(bool $lock = false): array
{
    return row('SELECT description, announcement FROM marketplace_settings WHERE id=1' . ($lock ? ' FOR UPDATE' : ''))
        ?? ['description'=>'Buy produce and livestock directly from farmers across Nepal.', 'announcement'=>''];
}

function browse(bool $saved): array
{
    global $savedIds;
    $where = [AVAILABLE];
    $params = [];
    if ($saved) {
        $ids = array_keys($savedIds);
        if (!$ids) {
            return [];
        }
        $where[] = 'p.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
        $params = $ids;
    }
    if (get('q') !== '') {
        $term = '%' . strtr(get('q'), ['!'=>'!!', '%'=>'!%', '_'=>'!_']) . '%';
        $where[] = "(p.name LIKE ? ESCAPE '!' OR p.local_name LIKE ? ESCAPE '!' OR f.name LIKE ? ESCAPE '!'
                     OR p.pickup_area LIKE ? ESCAPE '!' OR p.species LIKE ? ESCAPE '!' OR p.breed LIKE ? ESCAPE '!'
                     OR p.district LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!')";
        array_push($params, $term, $term, $term, $term, $term, $term, $term, $term);
    }
    foreach (['category'=>'p.category_id = ?', 'district'=>'p.district = ?', 'unit'=>'p.unit = ?',
              'min'=>'p.price >= ?', 'max'=>'p.price <= ?'] as $key => $clause) {
        if (get($key) !== '') {
            $where[] = $clause;
            $params[] = get($key);
        }
    }
    $order = match (get('sort')) {
        'low' => 'p.price ASC, p.id DESC',
        'high' => 'p.price DESC, p.id DESC',
        'stock' => 'p.quantity DESC, p.id DESC',
        default => 'p.created_at DESC, p.id DESC',
    };
    return query('SELECT p.*, f.name AS farmer, c.name AS category' . CATALOG .
        'WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order, $params)->fetchAll();
}

function uploadPhoto(): ?string
{
    $file = $_FILES['photo'] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
        throw new DomainException('Choose a photo under 5 MB.');
    }
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG=>'jpg', IMAGETYPE_PNG=>'png', IMAGETYPE_WEBP=>'webp'];
    if (!$info || !isset($types[$info[2]]) || $info[0] * $info[1] > 50000000) {
        throw new DomainException('Choose a JPG, PNG or WebP image up to 50 megapixels.');
    }
    $name = 'upload-' . bin2hex(random_bytes(16)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], ROOT . '/var/uploads/' . $name)) {
        throw new DomainException('The photo could not be saved. Please try again.');
    }
    return $name;
}

function saveListing(): never
{
    global $user;
    requireRole('farmer');
    if (!$user['verified']) {
        throw new DomainException('Your farmer account needs administrator approval before you can publish.');
    }
    $id = (int) post('id');
    $current = $id ? row('SELECT * FROM products WHERE id = ? AND farmer_id = ?', [$id, $user['id']]) : null;
    if ($id && !$current) {
        throw new DomainException('Listing unavailable.');
    }
    $category = row('SELECT id, name FROM categories WHERE id = ? AND active = 1', [(int) post('category')]);
    $unit = $current['unit'] ?? post('unit');
    if (!$category || !in_array($unit, UNITS, true)) {
        throw new DomainException('Choose a current category and unit.');
    }
    $livestock = $category['name'] === 'Livestock';
    if ($livestock !== in_array($unit, ['animal', 'bird'], true)) {
        throw new DomainException('Choose animal or bird for livestock. For a different unit, create a new listing.');
    }
    $area = requireText('pickup_area', 'a pickup area', 100, true);
    $species = $livestock ? requireText('species', 'the animal type', 50) : '';
    $breed = $livestock ? requireText('breed', 'the breed', 80, true) : '';
    $age = $livestock ? requireText('animal_age', 'the age', 40, true) : '';
    $name = requireText('name', 'a product name', 90);
    $local = requireText('local_name', 'the local name', 100, true);
    $description = requireText('description', 'a description', 1200);
    $district = validateDistrict();
    $price = validateAmount(post('price'));
    $stock = validateAmount(post('quantity'), $unit, (bool) $current);
    $photo = uploadPhoto();
    if (!$photo && !$current) {
        throw new DomainException('Add a photo of your product.');
    }
    $values = [$name, $local, $description, $district, $area, $species, $breed, $age, $price, $stock, $category['id'], $photo ?? $current['photo'], $user['id']];
    try {
        if ($current) {
            $result = query('UPDATE products SET name=?, local_name=?, description=?, district=?, pickup_area=?,
                         species=?, breed=?, animal_age=?, price=?, quantity=?,
                         category_id=?, photo=?, revision=revision+1 WHERE farmer_id=? AND id=? AND revision=?',
                         [...$values, $id, (int) post('revision')]);
            if (!$result->rowCount()) {
                throw new DomainException('Stock or listing details changed while you were editing. Reload before saving again.');
            }
        } else {
            query('INSERT INTO products (name,local_name,description,district,pickup_area,species,breed,animal_age,price,quantity,category_id,photo,farmer_id,unit)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$values, $unit]);
        }
    } catch (Throwable $error) {
        if ($photo) {
            unlink(ROOT . '/var/uploads/' . $photo);
        }
        throw $error;
    }
    redirect('?page=listings', $current ? 'Listing updated.' : 'Listing published.');
}

function toggleListing(): never
{
    global $user;
    requireRole('farmer');
    if (!$user['verified']) {
        throw new DomainException('Farmer verification is required to manage listings.');
    }
    query('UPDATE products SET published = ?, revision = revision + 1 WHERE id = ? AND farmer_id = ?',
        [(int) (post('publish') === '1'), (int) post('id'), $user['id']]);
    redirect('?page=listings');
}

function publicFarm(int $id): ?array
{
    return row("SELECT id, name, district FROM users WHERE id=? AND role='farmer' AND active=1 AND verified=1", [$id]);
}

function savedListingIds(): array
{
    global $user, $role;
    if ($role === 'buyer') {
        return array_fill_keys(query('SELECT product_id FROM saved_listings WHERE user_id=? AND removed_at IS NULL',
                                    [$user['id']])->fetchAll(PDO::FETCH_COLUMN), true);
    }
    return $role === 'visitor' ? ($_SESSION['saved'] ?? []) : [];
}

function saveFavorite(): never
{
    global $user, $role, $page;
    requireRole('buyer', 'visitor');
    if (!in_array($page, ['market','saved','product','farm'], true)) {
        throw new DomainException('Open a public listing to save it.');
    }
    $id = (int) post('id');
    $current = $role === 'buyer'
        ? row('SELECT 1 FROM saved_listings WHERE user_id=? AND product_id=? AND removed_at IS NULL', [$user['id'], $id]) !== null
        : isset($_SESSION['saved'][$id]);
    $save = post('save', $current ? '0' : '1') === '1';
    if ($save && !row('SELECT p.id' . CATALOG . 'WHERE p.id=? AND ' . AVAILABLE, [$id])) {
        throw new DomainException('This listing is no longer available.');
    }
    if ($role === 'buyer') {
        if ($save) {
            query('INSERT INTO saved_listings (user_id, product_id) VALUES (?, ?)
                   ON DUPLICATE KEY UPDATE removed_at=NULL', [$user['id'], $id]);
        } else {
            query('UPDATE saved_listings SET removed_at=CURRENT_TIMESTAMP
                   WHERE user_id=? AND product_id=? AND removed_at IS NULL', [$user['id'], $id]);
        }
    } elseif ($save) {
        $_SESSION['saved'][$id] = true;
    } else {
        unset($_SESSION['saved'][$id]);
    }
    if (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') {
        header('Content-Type: application/json');
        echo json_encode(['saved'=>$save]);
        exit;
    }
    redirect('?' . http_build_query($_GET));
}
