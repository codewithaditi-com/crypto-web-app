<?php
declare(strict_types=1);

/**
 * CoinNest Demo — Application Bootstrap
 * Loads non-public config, initializes secure sessions, CSRF, and common helpers.
 * Pass COIN_AREA='admin' before requiring this file to isolate admin sessions completely.
 */

if (!defined('COINNEST_ROOT')) {
    define('COINNEST_ROOT', dirname(__DIR__));
}
if (!defined('COIN_AREA')) {
    define('COIN_AREA', 'user');
}

$GLOBALS['cn_config'] = require COINNEST_ROOT . '/config/config.php';
$localCfgFile = COINNEST_ROOT . '/config/config.local.php';
if (is_file($localCfgFile)) {
    $localCfg = require $localCfgFile;
    if (is_array($localCfg)) {
        $GLOBALS['cn_config'] = array_replace_recursive($GLOBALS['cn_config'], $localCfg);
    }
}

function cfg(string $path, mixed $default = null): mixed
{
    $value = $GLOBALS['cn_config'];
    foreach (explode('.', $path) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

date_default_timezone_set((string)cfg('timezone', 'Asia/Kolkata'));

if ((bool)cfg('debug', false)) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// Security headers (fallback when mod_headers isn't available)
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

// Completely isolated session cookies for user vs admin areas
$isHttps = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
    (($_SERVER['SERVER_PORT'] ?? null) == 443) ||
    (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
);

if (session_status() === PHP_SESSION_NONE) {
    $sessionName = COIN_AREA === 'admin'
        ? (string)cfg('security.admin_session_name', 'COINNEST_ADMIN_SESS')
        : (string)cfg('security.user_session_name', 'COINNEST_USER_SESS');

    session_name($sessionName);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => COIN_AREA === 'admin' ? '/' : '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

require_once COINNEST_ROOT . '/includes/db.php';
require_once COINNEST_ROOT . '/includes/auth.php';
require_once COINNEST_ROOT . '/includes/coingecko.php';
require_once COINNEST_ROOT . '/includes/trading.php';
require_once COINNEST_ROOT . '/includes/layout.php';

// ---- Output & Input Helpers ----

function e(mixed $val): string
{
    return htmlspecialchars((string)$val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post_str(string $key, int $maxLen = 5000): string
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = trim($v);
    if (mb_strlen($v, 'UTF-8') > $maxLen) {
        $v = mb_substr($v, 0, $maxLen, 'UTF-8');
    }
    return $v;
}

function get_str(string $key, int $maxLen = 200): string
{
    $v = $_GET[$key] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = trim($v);
    if (mb_strlen($v, 'UTF-8') > $maxLen) {
        $v = mb_substr($v, 0, $maxLen, 'UTF-8');
    }
    return $v;
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function redirect(string $url): void
{
    $clean = str_replace(["\r", "\n"], '', $url);
    header('Location: ' . $clean);
    exit;
}

function app_url(string $path = ''): string
{
    $base = rtrim((string)cfg('app_url', ''), '/');
    if ($base === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $rawHost = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
        $host = preg_match('/^[a-zA-Z0-9.-]+(?::\d{1,5})?$/', $rawHost) ? $rawHost : 'localhost';
        $base = $scheme . '://' . $host;
    }
    return $base . '/' . ltrim($path, '/');
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($f) ? $f : null;
}

// ---- CSRF Protection ----

function csrf_token(): string
{
    $key = COIN_AREA === 'admin' ? 'csrf_admin' : 'csrf_user';
    if (empty($_SESSION[$key]) || !is_string($_SESSION[$key])) {
        $_SESSION[$key] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$key];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf_token(?string $token): bool
{
    if (!is_string($token) || $token === '') {
        return false;
    }
    return hash_equals(csrf_token(), $token);
}

function require_csrf(): void
{
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!verify_csrf_token(is_string($token) ? $token : '')) {
        http_response_code(419);
        if (str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') ||
            str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Invalid or expired security token. Please refresh the page.']);
            exit;
        }
        exit('Security check failed (CSRF). Please go back, refresh the page, and try again.');
    }
}

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---- Formatting Helpers ----

function format_inr(float $amount, int $decimals = 2): string
{
    $neg = $amount < 0;
    $abs = abs($amount);
    $fixed = number_format($abs, $decimals, '.', '');
    [$intPart, $decPart] = array_pad(explode('.', $fixed), 2, '');

    if (strlen($intPart) > 3) {
        $last3 = substr($intPart, -3);
        $rest = substr($intPart, 0, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) ?? $rest;
        $intPart = $rest . ',' . $last3;
    }
    $sign = $neg ? '-' : '';
    return $sign . '₹' . $intPart . ($decimals > 0 ? '.' . $decPart : '');
}

function format_money(float $amountInr, string $currency = 'INR', ?int $decimals = null): string
{
    if ($currency === 'USD') {
        $rate = max(1.0, (float)cfg('usd_inr_rate', 84.0));
        $usd = $amountInr / $rate;
        $d = $decimals ?? ($usd < 10 ? 2 : 2);
        return ($usd < 0 ? '-' : '') . '$' . number_format(abs($usd), $d);
    }
    $d = $decimals ?? (abs($amountInr) < 100 ? 2 : 0);
    return format_inr($amountInr, $d);
}

function format_qty(float $qty): string
{
    if ($qty == 0.0) {
        return '0';
    }
    if (abs($qty) >= 1) {
        return rtrim(rtrim(number_format($qty, 4, '.', ''), '0'), '.');
    }
    return rtrim(rtrim(number_format($qty, 8, '.', ''), '0'), '.');
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach ($parts as $p) {
        if ($p !== '') {
            $out .= strtoupper(mb_substr($p, 0, 1, 'UTF-8'));
        }
        if (mb_strlen($out, 'UTF-8') >= 2) {
            break;
        }
    }
    return $out !== '' ? $out : 'CN';
}

function sanitize_external_url(string $url, string $fallback = 'https://t.me/'): string
{
    $url = trim($url);
    if ($url === '') {
        return $fallback;
    }
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return $fallback;
    }
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['https', 'http'], true) ? $url : $fallback;
}

/**
 * Validates admin-editable button links: permits http(s) URLs or safe relative paths.
 * Blocks javascript:, data:, vbscript:, protocol-relative //host, and CRLF.
 */
function sanitize_button_url(string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (preg_match('/[\r\n\0]/', $url)) {
        return null;
    }
    if (str_starts_with($url, '//')) {
        return null;
    }
    if (preg_match('#^https?://#i', $url)) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : null;
    }
    // Reject any other scheme (javascript:, data:, etc.)
    if (preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $url)) {
        return null;
    }
    return preg_match('#^[a-zA-Z0-9_./?=&%\#-]+$#', $url) ? $url : null;
}

function get_button_link(string $key, string $default): string
{
    $custom = trim(get_setting($key, ''));
    if ($custom === '') {
        return $default;
    }
    $safe = sanitize_button_url($custom);
    return ($safe !== null && $safe !== '') ? $safe : $default;
}

function link_target_attrs(string $url): string
{
    return preg_match('#^https?://#i', $url) ? ' target="_blank" rel="noopener noreferrer"' : '';
}
