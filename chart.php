<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$coin = get_str('coin', 80) ?: 'usd-coin';
$days = get_str('days', 4) ?: '7';

// Only allow chart queries for listed active coins to prevent arbitrary cache abuse
$exists = db_query('SELECT id FROM coins WHERE coingecko_id = ? AND is_active = 1 LIMIT 1', [$coin])->fetch();
if (!$exists) {
    json_response(['ok' => false, 'error' => 'Coin not listed.'], 404);
}

$chart = get_coin_chart($coin, $days);
json_response([
    'ok'     => true,
    'coin'   => $coin,
    'days'   => $chart['days'],
    'source' => $chart['source'],
    'prices' => $chart['prices'],
]);
