<?php
declare(strict_types=1);

/**
 * CoinNest Demo — Configuration Template
 * Copy to config.php (or edit config.php directly) with your MilesWeb credentials.
 * This folder is blocked from public HTTP access via .htaccess.
 *
 * SECURITY TIP: On MilesWeb, you may also place config.php one level ABOVE public_html
 * and update the require path in includes/bootstrap.php if desired.
 */

return [
    // Application
    'app_name'        => 'CoinNest',
    'app_tagline'     => 'Paper Trading Demo',
    'app_url'         => 'https://your-domain.com', // No trailing slash! Used in password reset links
    'timezone'        => 'Asia/Kolkata',
    'debug'           => false, // Always false in production

    // Demo paper-trading rules (NO real money)
    'initial_balance' => 100000.00, // ₹1,00,000 starting virtual cash
    'trade_fee_rate'  => 0.001,     // 0.1% simulated brokerage fee
    'usd_inr_rate'    => 84.00,     // Fallback display conversion for USD preference

    // MySQL Database (MilesWeb cPanel -> MySQL Databases)
    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'your_cpanel_coinnest',
        'user'    => 'your_cpanel_dbuser',
        'pass'    => 'CHANGE_ME_STRONG_DB_PASSWORD',
        'charset' => 'utf8mb4',
    ],

    // CoinGecko API & server-side file cache
    'coingecko' => [
        'base_url'        => 'https://api.coingecko.com/api/v3',
        'api_key'         => '',  // Optional Demo API key from coingecko.com
        'price_cache_ttl' => 60,  // Seconds
        'chart_cache_ttl' => 300, // Seconds
        'timeout_seconds' => 8,
    ],

    // SMTP Settings for Forgot Password emails (MilesWeb Email Accounts / Gmail App Password)
    'smtp' => [
        'host'       => 'mail.your-domain.com',
        'port'       => 465,         // 465 (ssl) or 587 (tls)
        'encryption' => 'ssl',       // 'ssl', 'tls', or 'none'
        'username'   => 'noreply@your-domain.com',
        'password'   => 'CHANGE_ME_SMTP_PASSWORD',
        'from_email' => 'noreply@your-domain.com',
        'from_name'  => 'CoinNest Demo',
        'timeout'    => 12,
    ],

    // Security & rate limiting
    'security' => [
        'user_session_name'  => 'COINNEST_USER_SESS',
        'admin_session_name' => 'COINNEST_ADMIN_SESS',
        'login_max_attempts' => 5,
        'login_window_mins'  => 15,
        'reset_token_mins'   => 30,
    ],
];
