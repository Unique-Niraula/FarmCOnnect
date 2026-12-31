<?php
declare(strict_types=1);

$file = $_GET['file'] ?? '';
if (!is_string($file) || !preg_match('/^upload-[0-9a-f]{32}\.(jpg|png|webp)$/D', $file, $match)) {
    http_response_code(404);
    exit;
}
$path = __DIR__ . '/../var/uploads/' . $file;
if (!is_file($path)) {
    http_response_code(404);
    exit;
}
header('Content-Type: image/' . ($match[1] === 'jpg' ? 'jpeg' : $match[1]));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=604800, immutable');
readfile($path);
