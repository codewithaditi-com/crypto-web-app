<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

$user = require_user();
$raw = file_get_contents('php://input');
$body = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
$headerCsrf = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
$csrf = $headerCsrf !== '' ? $headerCsrf : (is_array($body) ? (string)($body['csrf_token'] ?? '') : '');
if (!verify_csrf_token($csrf)) {
    json_response(['ok' => false, 'error' => 'Invalid security token. Please refresh the page.'], 419);
}

$coinId = is_array($body) ? (int)($body['coin_id'] ?? 0) : (int)post_str('coin_id', 12);
$side   = is_array($body) ? strtolower((string)($body['side'] ?? '')) : strtolower(post_str('side', 8));
$amount = is_array($body) ? (float)($body['amount_inr'] ?? 0) : (float)post_str('amount_inr', 24);

$result = execute_demo_trade((int)$user['id'], $coinId, $side, $amount);
json_response($result, $result['ok'] ? 200 : 400);
