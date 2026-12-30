<?php
declare(strict_types=1);
define('COIN_AREA', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_admin();

$id = (int)get_str('id', 16);
$row = db_query('SELECT screenshot_file FROM payment_requests WHERE id = ? LIMIT 1', [$id])->fetch();
if (!$row) {
    http_response_code(404);
    exit('Screenshot not found.');
}

$safeFile = basename((string)$row['screenshot_file']);
$path = COINNEST_ROOT . '/uploads/proofs/' . $safeFile;
if ($safeFile === '' || !is_file($path)) {
    http_response_code(404);
    exit('Screenshot file missing.');
}

$ext = strtolower(pathinfo($safeFile, PATHINFO_EXTENSION));
$mimeMap = [
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'webp' => 'image/webp',
];
$mime = $mimeMap[$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');
header('Content-Length: ' . filesize($path));
readfile($path);
exit;
