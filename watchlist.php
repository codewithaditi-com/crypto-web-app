<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

$user = require_user();
$raw = file_get_contents('php://input');
$body = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
$csrf = is_array($body) ? (string)($body['csrf_token'] ?? '') : '';
$headerCsrf = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verify_csrf_token($headerCsrf !== '' ? $headerCsrf : $csrf)) {
    json_response(['ok' => false, 'error' => 'Invalid security token. Refresh the page.'], 419);
}

$coinId = is_array($body) ? (int)($body['coin_id'] ?? 0) : (int)post_str('coin_id', 12);
$exists = db_query('SELECT id FROM coins WHERE id = ? AND is_active = 1 LIMIT 1', [$coinId])->fetch();
if (!$exists) {
    json_response(['ok' => false, 'error' => 'Coin not found.'], 404);
}

$existing = db_query('SELECT 1 FROM watchlist WHERE user_id = ? AND coin_id = ? LIMIT 1', [(int)$user['id'], $coinId])->fetchColumn();
if ($existing) {
    db_query('DELETE FROM watchlist WHERE user_id = ? AND coin_id = ?', [(int)$user['id'], $coinId]);
    json_response(['ok' => true, 'watchlisted' => false]);
}
db_query('INSERT INTO watchlist (user_id, coin_id) VALUES (?, ?)', [(int)$user['id'], $coinId]);
json_response(['ok' => true, 'watchlisted' => true]);
