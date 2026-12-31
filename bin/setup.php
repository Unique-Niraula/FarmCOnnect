<?php
declare(strict_types=1);

require __DIR__ . '/../app/database.php';

$db = connectDatabase();
$demo = in_array('--demo', $argv, true);
$credentials = ROOT . '/var/demo-accounts.txt';
$accounts = [];
if (!is_dir(ROOT . '/var/uploads')) {
    mkdir(ROOT . '/var/uploads', 0700, true);
}

function newUser(string $name, string $role, string $email, string $district, string $password, string $phone): int
{
    global $db;
    query('INSERT INTO users (name, role, email, district, password_hash, phone, verified)
           VALUES (?, ?, ?, ?, ?, ?, 1)', [$name, $role, $email, $district, password_hash($password, PASSWORD_DEFAULT), $phone]);
    return (int) $db->lastInsertId();
}

transaction(function () use ($demo, &$accounts) {
    if (!row('SELECT id FROM categories LIMIT 1')) {
        foreach (['Vegetables'=>'carrot', 'Fruits'=>'apple', 'Grains'=>'wheat', 'Pulses'=>'bean', 'Spices'=>'sprout', 'Dairy'=>'milk'] as $name=>$icon) {
            query('INSERT INTO categories (name, icon) VALUES (?, ?)', [$name, $icon]);
        }
    }
    foreach (['Livestock'=>'paw-print', 'Other farm products'=>'leaf'] as $name=>$icon) {
        if (!row('SELECT id FROM categories WHERE name=?', [$name])) {
            query('INSERT INTO categories (name, icon) VALUES (?, ?)', [$name, $icon]);
        }
    }
    if (row('SELECT id FROM users LIMIT 1')) {
        return;
    }
    if (!$demo) {
        $email = getenv('FARM_ADMIN_EMAIL');
        $password = getenv('FARM_ADMIN_PASSWORD');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password ?: '') < 12 || strlen($password) > 72) {
            throw new RuntimeException('Set FARM_ADMIN_EMAIL and FARM_ADMIN_PASSWORD (12–72 bytes) for the first administrator.');
        }
        newUser('Administrator', 'admin', $email, '', $password, '');
        return;
    }
    $add = function (string $name, string $role, string $user, string $district) use (&$accounts) {
        $password = bin2hex(random_bytes(8));
        $email = $user . '@farmconnect.test';
        $accounts[] = sprintf("%-9s %-22s %-32s %s", ucfirst($role), $name, $email, $password);
        return newUser($name, $role, $email, $district, $password, '980000000' . count($accounts));
    };
    $add('Market Admin', 'admin', 'admin', 'Kathmandu');
    $add('Nisha Rai', 'buyer', 'buyer', 'Lalitpur');
    $samples = require ROOT . '/database/samples.php';
    $farmers = [];
    foreach ($samples as $sample) {
        $farmer = $sample[3];
        $user = $farmers ? strtolower(explode(' ', $farmer)[0]) : 'farmer';
        $farmers[$farmer] ??= $add($farmer, 'farmer', $user, $sample[4]);
    }
    foreach (array_reverse($samples) as [$name, $alias, $category, $farmer, $district, $price, $unit, $stock, $photo, $description]) {
        $categoryId = row('SELECT id FROM categories WHERE name = ?', [$category])['id'];
        query('INSERT INTO products (farmer_id, category_id, name, local_name, description, district, price, unit, quantity, photo)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
              [$farmers[$farmer], $categoryId, $name, $alias, $description, $district, $price, $unit, $stock, $photo . '.webp']);
    }
});
if ($accounts) {
    umask(0077);
    file_put_contents($credentials, "FarmConnect • local sample accounts only\nRole      Name                   Email                            Password\n" .
        implode("\n", $accounts) . "\n\nUse the first farmer for Local Tomatoes. All names, phone numbers and listings are fictional.\n", LOCK_EX);
}

// Add the animal examples once, including for existing classroom installations.
$animalMarker = ROOT . '/var/livestock-seeded';
if ($demo && ($accounts || is_file($credentials)) && !file_exists($animalMarker)) {
    transaction(function () {
        if (row("SELECT id FROM products WHERE photo IN ('goats.webp','buffalo.webp','poultry.webp','piglets.webp') LIMIT 1")) {
            return;
        }
        $category = row("SELECT id FROM categories WHERE name='Livestock'")['id'];
        $firstDate = row('SELECT UNIX_TIMESTAMP(MIN(created_at)) AS stamp FROM products')['stamp'] ?? time();
        $examples = [
            ['farmer', 'Hill Goats', 'Bakhra, बाख्रा', 'Goat', 'Khari', '14 months', 'Panchkhal', 16500, 4, 'goats',
             'Raised on grass and tree fodder. You can visit our shed in the morning to choose a goat.'],
            ['hari', 'Dairy Buffalo', 'Bhainsi, भैंसी', 'Buffalo', 'Local', '5 years', 'Dhunibeshi', 115000, 1, 'buffalo',
             'One milking buffalo. Message me to arrange a visit at morning milking time.'],
            ['rajan', 'Backyard Hens', 'Kukhura, कुखुरा', 'Poultry', 'Local', '8 months', 'Thimi', 1200, 12, 'poultry',
             'Free-ranging hens from our orchard. Please bring a carrier when you collect them.'],
            ['anita', 'Weaned Piglets', 'Bangur, बङ्गुर', 'Pig', 'Crossbred', '10 weeks', 'Rajbiraj', 6500, 6, 'piglets',
             'Weaned and eating solid feed. Available individually or together from our farm.'],
        ];
        foreach ($examples as [$account, $name, $local, $species, $breed, $age, $area, $price, $stock, $photo, $description]) {
            $farmer = row("SELECT id, district FROM users WHERE email=? AND role='farmer'", [$account . '@farmconnect.test']);
            if (!$farmer || row('SELECT id FROM products WHERE farmer_id=? AND photo=?', [$farmer['id'], $photo . '.webp'])) {
                continue;
            }
            query('INSERT INTO products (farmer_id,category_id,name,local_name,species,breed,animal_age,pickup_area,district,
                   price,unit,quantity,photo,description,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                  [$farmer['id'], $category, $name, $local, $species, $breed, $age, $area, $farmer['district'],
                   $price, $species === 'Poultry' ? 'bird' : 'animal', $stock, $photo . '.webp', $description,
                   gmdate('Y-m-d H:i:s', $firstDate - 1)]);
        }
    });
    touch($animalMarker);
}
