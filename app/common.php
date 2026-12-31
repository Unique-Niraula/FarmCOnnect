<?php
declare(strict_types=1);

const DISTRICTS = [
    'Achham', 'Arghakhanchi', 'Baglung', 'Baitadi', 'Bajhang', 'Bajura', 'Banke', 'Bara',
    'Bardiya', 'Bhaktapur', 'Bhojpur', 'Chitwan', 'Dadeldhura', 'Dailekh', 'Dang',
    'Darchula', 'Dhading', 'Dhankuta', 'Dhanusha', 'Dolakha', 'Dolpa', 'Doti', 'Gorkha',
    'Gulmi', 'Humla', 'Ilam', 'Jajarkot', 'Jhapa', 'Jumla', 'Kailali', 'Kalikot', 'Kanchanpur',
    'Kapilvastu', 'Kaski', 'Kathmandu', 'Kavrepalanchok', 'Khotang', 'Lalitpur', 'Lamjung',
    'Mahottari', 'Makwanpur', 'Manang', 'Morang', 'Mugu', 'Mustang', 'Myagdi', 'Nawalpur',
    'Nuwakot', 'Okhaldhunga', 'Palpa', 'Panchthar', 'Parasi', 'Parbat', 'Parsa', 'Pyuthan',
    'Ramechhap', 'Rasuwa', 'Rautahat', 'Rolpa', 'Rukum East', 'Rukum West', 'Rupandehi',
    'Salyan', 'Sankhuwasabha', 'Saptari', 'Sarlahi', 'Sindhuli', 'Sindhupalchok', 'Siraha',
    'Solukhumbu', 'Sunsari', 'Surkhet', 'Syangja', 'Tanahun', 'Taplejung', 'Terhathum', 'Udayapur',
];
const UNITS = ['kg', 'litre', 'piece', 'bunch', 'dozen', 'animal', 'bird'];
const STATUSES = ['pending', 'countered', 'accepted', 'declined', 'cancelled', 'completed'];

function get(string $key, string $fallback = ''): string
{
    return is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : $fallback;
}

function post(string $key, string $fallback = ''): string
{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : $fallback;
}

function escape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function icon(string $name): string
{
    if (!preg_match('/^[a-z0-9-]+$/', $name)) {
        $name = 'leaf';
    }
    $file = ROOT . '/public/assets/icons/' . $name . '.svg';
    $svg = file_get_contents(is_file($file) ? $file : ROOT . '/public/assets/icons/leaf.svg');
    return str_replace('<svg', '<svg aria-hidden="true"', $svg);
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . escape($_SESSION['csrf']) . '">';
}

function redirect(string $url, string $notice = ''): never
{
    if ($notice !== '') {
        $_SESSION['notice'] = $notice;
    }
    header('Location: ' . $url, true, 303);
    exit;
}

function options(array $values, string|int $selected): string
{
    $html = '';
    foreach ($values as $value => $label) {
        $state = (string) $selected === (string) $value ? ' selected' : '';
        $html .= '<option value="' . escape($value) . '"' . $state . '>' . escape($label) . '</option>';
    }
    return $html;
}

function number(string|int|float $value): string
{
    return rtrim(rtrim(number_format((float) $value, 2, '.', ','), '0'), '.');
}

function amount(string $quantity, string $unit): string
{
    $plural = ['bunch'=>'bunches', 'piece'=>'pieces', 'litre'=>'litres', 'animal'=>'animals', 'bird'=>'birds'];
    $name = (float) $quantity === 1.0 ? $unit : ($plural[$unit] ?? $unit);
    return number($quantity) . ' ' . escape($name);
}

function price(string|float $value, string $unit): string
{
    return '<strong class="price">Rs. ' . number($value) . '</strong><span class="unit"> / ' . escape($unit) . '</span>';
}

function photoUrl(string $photo): string
{
    return str_starts_with($photo, 'upload-') ? 'photo.php?file=' . rawurlencode($photo) : 'assets/photos/' . rawurlencode($photo);
}

function requireRole(string ...$allowed): void
{
    global $role;
    if (!in_array($role, $allowed, true)) {
        throw new DomainException('Sign in with an account that can perform this action.');
    }
}

function requireText(string $key, string $label, int $max, bool $optional = false): string
{
    $value = post($key);
    if (!$optional && $value === '') {
        throw new DomainException("Enter $label.");
    }
    if (!preg_match('/^.{0,' . $max . '}$/usD', $value)) {
        throw new DomainException("Use up to $max characters for $label.");
    }
    return $value;
}

function validateDistrict(): string
{
    if (!in_array(post('district'), DISTRICTS, true)) {
        throw new DomainException('Choose a district in Nepal.');
    }
    return post('district');
}

function validateAmount(string $value, string $unit = 'kg', bool $allowZero = false): string
{
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $value) || (!$allowZero && (float) $value <= 0)) {
        throw new DomainException('Enter a valid amount with up to two decimal places' . ($allowZero ? '.' : ' greater than zero.'));
    }
    if (!in_array($unit, ['kg','litre'], true) && (float) $value != (int) $value) {
        throw new DomainException('Use a whole number for this unit.');
    }
    return $value;
}

function pickup(array $item): string
{
    return escape(($item['pickup_area'] !== '' ? $item['pickup_area'] . ', ' : '') . $item['district']);
}
