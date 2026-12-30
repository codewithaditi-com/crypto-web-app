<?php
declare(strict_types=1);

/**
 * CoinNest Demo — Isolated User & Admin Authentication + Login Rate Limiter
 */

function is_rate_limited(string $scope, string $identifier): bool
{
    $maxAttempts = max(1, (int)cfg('security.login_max_attempts', 5));
    $windowMins  = max(1, min(1440, (int)cfg('security.login_window_mins', 15)));
    $cutoff = date('Y-m-d H:i:s', time() - ($windowMins * 60));
    $ip = client_ip();
    $id = strtolower(trim($identifier));

    // Action-scoped keys (reset:, contact:) match exact identifier so they never lock out logins
    if (str_starts_with($id, 'reset:') || str_starts_with($id, 'contact:')) {
        $stmt = db_query(
            'SELECT COUNT(*) FROM login_attempts
             WHERE scope = ? AND attempted_at >= ? AND identifier = ?',
            [$scope, $cutoff, $id]
        );
        return ((int)$stmt->fetchColumn()) >= $maxAttempts;
    }

    // Login attempts exclude reset:/contact: records when counting by IP
    $stmt = db_query(
        "SELECT COUNT(*) FROM login_attempts
         WHERE scope = ? AND attempted_at >= ?
           AND identifier NOT LIKE 'reset:%'
           AND identifier NOT LIKE 'contact:%'
           AND (identifier = ? OR ip_address = ?)",
        [$scope, $cutoff, $id, $ip]
    );
    return ((int)$stmt->fetchColumn()) >= $maxAttempts;
}

function record_failed_login(string $scope, string $identifier): void
{
    db_query(
        'INSERT INTO login_attempts (scope, identifier, ip_address) VALUES (?, ?, ?)',
        [$scope, strtolower(trim($identifier)), client_ip()]
    );
}

function clear_login_attempts(string $scope, string $identifier): void
{
    db_query(
        'DELETE FROM login_attempts WHERE scope = ? AND (identifier = ? OR ip_address = ?)',
        [$scope, strtolower(trim($identifier)), client_ip()]
    );
    // Occasional housekeeping for stale attempts older than 24 hours
    if (random_int(1, 20) === 1) {
        db_query('DELETE FROM login_attempts WHERE attempted_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    }
}

// ---- User Auth (COIN_AREA === 'user') ----

function current_user(): ?array
{
    if (COIN_AREA !== 'user') {
        return null;
    }
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;

    $uid = (int)($_SESSION['user_id'] ?? 0);
    if ($uid <= 0) {
        return null;
    }

    $row = db_query(
        'SELECT id, full_name, email, virtual_balance, currency_pref, theme_pref, is_blocked, created_at, last_login_at
         FROM users WHERE id = ? LIMIT 1',
        [$uid]
    )->fetch();

    if (!$row || (int)$row['is_blocked'] === 1) {
        unset($_SESSION['user_id']);
        return null;
    }
    $user = $row;
    return $user;
}

function require_user(): array
{
    $user = current_user();
    if (!$user) {
        if (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/api/')) {
            json_response(['ok' => false, 'error' => 'Please log in to continue.'], 401);
        }
        flash_set('error', 'Please log in to access your demo portfolio.');
        redirect('login.php');
    }
    return $user;
}

function login_user_session(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    db_query('UPDATE users SET last_login_at = ? WHERE id = ?', [db_now(), $userId]);
}

function logout_user_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ---- Admin Auth (COIN_AREA === 'admin') — Strictly Isolated ----

function current_admin(): ?array
{
    if (COIN_AREA !== 'admin') {
        return null;
    }
    static $loaded = false;
    static $admin = null;
    if ($loaded) {
        return $admin;
    }
    $loaded = true;

    $aid = (int)($_SESSION['admin_id'] ?? 0);
    if ($aid <= 0) {
        return null;
    }

    $row = db_query(
        'SELECT id, username, email, created_at, last_login_at FROM admins WHERE id = ? LIMIT 1',
        [$aid]
    )->fetch();

    if (!$row) {
        unset($_SESSION['admin_id']);
        return null;
    }
    $admin = $row;
    return $admin;
}

function require_admin(): array
{
    if (COIN_AREA !== 'admin') {
        http_response_code(403);
        exit('Forbidden');
    }
    $admin = current_admin();
    if (!$admin) {
        redirect('login.php');
    }
    return $admin;
}

function login_admin_session(int $adminId): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $adminId;
    db_query('UPDATE admins SET last_login_at = ? WHERE id = ?', [db_now(), $adminId]);
}
