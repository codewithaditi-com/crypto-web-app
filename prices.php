<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$market = get_market_data();
json_response([
    'ok'         => true,
    'source'     => $market['source'],
    'updated_at' => $market['updated_at'],
    'coins'      => $market['coins'],
]);
