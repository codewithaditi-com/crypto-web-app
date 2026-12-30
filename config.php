<?php
declare(strict_types=1);

/**
 * CoinNest Demo — Runtime Configuration (NON-PUBLIC)
 * Replace placeholders with your actual MilesWeb MySQL & SMTP credentials before going live.
 */

return [
    'app_name'        => 'CoinNest',
    'app_tagline'     => 'Paper Trading Demo',
    'app_url'         => 'https://your-domain.com',
    'timezone'        => 'Asia/Kolkata',
    'debug'           => false,

    'initial_balance' => 100000.00,
    'trade_fee_rate'  => 0.001,
    'usd_inr_rate'    => 84.00,

    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'your_cpanel_coinnest',
        'user'    => 'your_cpanel_dbuser',
        'pass'    => 'CHANGE_ME_STRONG_DB_PASSWORD',
        'charset' => 'utf8mb4',
    ],

    'coingecko' => [
        'base_url'        => 'https://api.coingecko.com/api/v3',
        'api_key'         => '',
        'price_cache_ttl' => 60,
        'chart_cache_ttl' => 300,
        'timeout_seconds' => 8,
    ],

    'smtp' => [
        'host'       => 'mail.your-domain.com',
        'port'       => 465,
        'encryption' => 'ssl',
        'username'   => 'noreply@your-domain.com',
        'password'   => 'CHANGE_ME_SMTP_PASSWORD',
        'from_email' => 'noreply@your-domain.com',
        'from_name'  => 'CoinNest Demo',
        'timeout'    => 12,
    ],

    'security' => [
        'user_session_name'  => 'COINNEST_USER_SESS',
        'admin_session_name' => 'COINNEST_ADMIN_SESS',
        'login_max_attempts' => 5,
        'login_window_mins'  => 15,
        'reset_token_mins'   => 30,
    ],
];
